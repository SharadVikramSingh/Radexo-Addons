<?php

/** Values of the section that is printed at the moment. Used by functions.php. */
class field_builder_output
{
    /** @var list<array{types: array, values: array, loops: list<array{name: string, rows: list<array>, types: array, index: int}>}> */
    private static array $stack = [];

    /**
     * @param array<string, array<string, mixed>> $types
     * @param array<int, string> $slots JSON of the REX_VALUEs
     */
    public static function start(array $types, array $slots): void
    {
        $slots = array_map(static fn ($json) => json_decode($json, true), $slots);
        $values = is_array($slots[1] ?? null) ? $slots[1] : [];
        foreach ($types as $name => $type) {
            if ('repeater' === $type['type']) {
                $values[$name] = $slots[$type['slot']] ?? [];
            }
        }
        self::$stack[] = ['types' => $types, 'values' => $values, 'loops' => []];
    }

    /** Starts a section and forgets the one before. */
    public static function section(array $types, array $slots): void
    {
        self::$stack = [];
        self::start($types, $slots);
    }

    /** Used by modules of version 1.0. */
    public static function end(): void
    {
        array_pop(self::$stack);
    }

    /** @return array{0: ?string, 1: mixed} type and stored value */
    private static function find(string $name, bool $sub): array
    {
        $section = end(self::$stack);
        if (!$section) {
            return [null, null];
        }
        if ($sub) {
            $loop = end($section['loops']);

            return $loop && $loop['index'] >= 0 ? self::typed($loop['types'][$name] ?? null, $loop['rows'][$loop['index']][$name] ?? null) : [null, null];
        }

        return self::typed($section['types'][$name] ?? null, $section['values'][$name] ?? null);
    }

    /** @return array{0: ?string, 1: mixed} */
    private static function typed(?array $type, mixed $value): array
    {
        return [$type['type'] ?? null, null === $value || '' === $value ? $type['default'] ?? $value : $value];
    }

    public static function get(string $name, bool $sub = false): mixed
    {
        [$type, $value] = self::find($name, $sub);
        if (null === $type) {
            return null;
        }
        if ('repeater' === $type) {
            return self::rows($value);
        }
        if (is_array($value)) {
            // some widgets of MForm store their value together with a name
            $value = $value['id'] ?? implode(',', array_filter($value, is_scalar(...)));
        }
        $value = trim((string) $value);

        return match ($type) {
            'true_false' => '' !== $value && '0' !== $value,
            'image', 'file' => self::media($value),
            'gallery' => array_values(array_filter(array_map(self::media(...), explode(',', $value)))),
            'link' => self::url($value),
            'richtext' => '' === $value ? '' : rex_markdown::factory()->parse($value),
            default => $value,
        };
    }

    public static function html(string $name, bool $sub = false): string
    {
        [$type] = self::find($name, $sub);
        $value = self::get($name, $sub);

        return match (true) {
            null === $value, 'repeater' === $type => '',
            'richtext' === $type => $value,
            'textarea' === $type => nl2br(rex_escape($value)),
            'image' === $type => self::img($value),
            'gallery' === $type => implode("\n", array_map(self::img(...), $value)),
            'file' === $type => rex_escape($value['url']),
            'true_false' === $type => $value ? '1' : '',
            'date' === $type => self::date($value),
            default => rex_escape($value),
        };
    }

    /** @return array{url: string, alt: string, title: string, filename: string, width: int, height: int, size: int}|null */
    private static function media(string $file): ?array
    {
        $media = '' !== $file ? rex_media::get($file) : null;

        return $media ? [
            'url' => rex_url::media($file), 'alt' => (string) $media->getTitle(), 'title' => (string) $media->getTitle(), 'filename' => $file,
            'width' => (int) $media->getWidth(), 'height' => (int) $media->getHeight(), 'size' => (int) $media->getSize(),
        ] : null;
    }

    private static function img(array $image): string
    {
        // responsive WebP images of this website, if available
        if (is_callable(['RedaxoWerk', 'img'])) {
            return RedaxoWerk::img($image['filename'], $image['alt'], '(max-width: 640px) 100vw, 600px');
        }

        return '<img src="' . rex_escape($image['url']) . '" alt="' . rex_escape($image['alt']) . '"' . ($image['width'] ? ' width="' . $image['width'] . '" height="' . $image['height'] . '"' : '') . ' loading="lazy">';
    }

    private static function url(string $value): string
    {
        // no script links
        if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $value)) {
            return '';
        }
        if (preg_match('~^(?:redaxo://|rex://)?(\d+)(#.*)?$~', $value, $m)) {
            return rex_article::get((int) $m[1]) ? rex_getUrl((int) $m[1], rex_clang::getCurrentId(), [], '&') . ($m[2] ?? '') : '';
        }

        return '' !== $value && !preg_match('~[/:#?]~', $value) && rex_media::get($value) ? rex_url::media($value) : $value;
    }

    private static function date(string $value): string
    {
        $time = '' !== $value ? strtotime($value) : false;

        return $time ? date('de' === rex_clang::getCurrent()->getCode() ? 'd.m.Y' : 'j F Y', $time) : rex_escape($value);
    }

    /** @return list<array<string, mixed>> rows that are switched on */
    private static function rows(mixed $rows): array
    {
        if (is_string($rows)) {
            $rows = json_decode($rows, true);
        }

        return array_values(array_filter(is_array($rows) ? $rows : [], static fn ($row) => is_array($row) && empty($row['__disabled'])));
    }

    public static function haveRows(string $name): bool
    {
        $key = array_key_last(self::$stack);
        if (null === $key) {
            return false;
        }
        $loops = &self::$stack[$key]['loops'];
        $loop = end($loops);
        if ($loop && $loop['name'] === $name) {
            if ($loop['index'] + 1 < count($loop['rows'])) {
                return true;
            }
            array_pop($loops);

            return false;
        }
        // a repeater inside the current row, otherwise one of the section
        $type = $loop ? $loop['types'][$name] ?? null : null;
        $rows = $type ? $loop['rows'][max(0, $loop['index'])][$name] ?? [] : self::$stack[$key]['values'][$name] ?? [];
        $type ??= self::$stack[$key]['types'][$name] ?? null;
        $rows = self::rows($rows);
        if (!$type || 'repeater' !== $type['type'] || !$rows) {
            return false;
        }
        $loops[] = ['name' => $name, 'rows' => $rows, 'types' => $type['fields'], 'index' => -1];

        return true;
    }

    public static function nextRow(): void
    {
        $key = array_key_last(self::$stack);
        if (null !== $key && self::$stack[$key]['loops']) {
            ++self::$stack[$key]['loops'][array_key_last(self::$stack[$key]['loops'])]['index'];
        }
    }
}
