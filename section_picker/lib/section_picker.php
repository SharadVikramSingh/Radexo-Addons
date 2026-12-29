<?php

/**
 * Popup with preview image, title and short text for "Add slice".
 * Own values are stored in rex_config (sections, design); everything left empty falls back to defaults.php.
 */
class section_picker
{
    /** Order of the groups in the popup. */
    public const GROUPS = ['header', 'content', 'services', 'portfolio', 'blog', 'contact', 'other'];

    /** Colour fields of the page "Design". */
    public const COLORS = [
        'head_bg' => '#171920', 'head_text' => '#ffffff',
        'popup_bg' => '#f3f6fb', 'group_text' => '#4a5160',
        'card_bg' => '#ffffff', 'card_title' => '#171920', 'card_text' => '#4a5160', 'image_bg' => '#e3e9f2',
        'accent' => '#004f99', 'accent_text' => '#ffffff',
    ];

    /** Layout fields of the page "Design". */
    public const LAYOUT = [
        'columns' => '4', 'ratio' => '16/10', 'fit' => 'cover', 'radius' => '14',
        'show_image' => '1', 'show_text' => '1', 'show_number' => '1', 'show_search' => '1', 'show_groups' => '1',
    ];

    /** Text fields of the page "Design" (empty = text in the language of the backend). */
    public const TEXTS = ['heading', 'intro', 'search'];

    /** @var array<string, array<string, string>>|null */
    private static ?array $defaults = null;
    private static bool $added = false;

    /** @return array<string, string> */
    public static function design(): array
    {
        $own = (array) rex_config::get('section_picker', 'design', []);
        $design = array_merge(self::COLORS, self::LAYOUT, array_intersect_key($own, self::COLORS + self::LAYOUT));
        foreach (self::TEXTS as $key) {
            $design[$key] = (string) ($own[$key] ?? '');
        }
        foreach (self::GROUPS as $group) {
            $design['group_' . $group] = (string) ($own['group_' . $group] ?? '');
        }

        return $design;
    }

    /** Own text or the default one, not escaped. */
    public static function text(string $key): string
    {
        return self::design()[$key] ?: rex_i18n::rawMsg('section_picker_default_' . $key);
    }

    /** Name under which a module is stored: its key, so settings survive a move to another website. */
    public static function moduleKey(int $id, ?string $key): string
    {
        return '' !== (string) $key ? (string) $key : 'id_' . $id;
    }

    /**
     * All modules with their values for the popup.
     *
     * @return array<string, array{id: int, name: string, number: string, own: array<string, string>, default: array<string, string>, title: string, text: string, group: string, image: string, color: string, hidden: bool}>
     */
    public static function sections(): array
    {
        self::$defaults ??= rex_extension::registerPoint(new rex_extension_point('SECTION_PICKER_DEFAULTS', require rex_path::addon('section_picker', 'defaults.php')));
        $all = (array) rex_config::get('section_picker', 'sections', []);
        $german = str_starts_with(rex_i18n::getLocale(), 'de');
        $sections = [];
        foreach (rex_sql::factory()->getArray('SELECT id, `key`, name FROM ' . rex::getTable('module') . ' ORDER BY name') as $m) {
            $key = self::moduleKey((int) $m['id'], $m['key']);
            $name = rex_i18n::translate((string) $m['name'], false);
            // "09 · Service cards" is split into number and name
            $number = '';
            if (preg_match('/^(\d+)\s*[·.:|–-]\s*(.+)$/u', $name, $match)) {
                [, $number, $name] = $match;
            }
            $d = self::$defaults[$key] ?? null;
            $file = 'previews/' . $key . '.webp';
            $default = [
                'title' => $d ? $d[$german ? 'title_de' : 'title_en'] : $name,
                'text' => $d ? $d[$german ? 'text_de' : 'text_en'] : '',
                'group' => $d['group'] ?? 'other',
                'image' => is_file(rex_path::addonAssets('section_picker', $file)) ? rex_url::addonAssets('section_picker', $file) : '',
            ];
            $own = array_map(strval(...), (array) ($all[$key] ?? []));
            $group = $own['group'] ?? '';
            $sections[$key] = [
                'id' => (int) $m['id'],
                'name' => $name,
                'number' => $number,
                'own' => $own,
                'default' => $default,
                'title' => ($own['title'] ?? '') ?: $default['title'],
                'text' => ($own['text'] ?? '') ?: $default['text'],
                'group' => in_array($group, self::GROUPS, true) ? $group : $default['group'],
                'image' => self::imageUrl($own['image'] ?? '') ?: $default['image'],
                'color' => $own['color'] ?? '',
                'hidden' => '1' === ($own['hidden'] ?? ''),
            ];
        }

        return $sections;
    }

    /** Small version of an image from the media pool, empty if it does not exist. */
    private static function imageUrl(string $file): string
    {
        $media = '' !== $file ? rex_media::get($file) : null;
        if (!$media) {
            return '';
        }
        if ('svg' !== strtolower($media->getExtension()) && rex_addon::get('media_manager')->isAvailable()) {
            return rex_media_manager::getUrl('rex_media_medium', $file, $media->getUpdateDate(), false);
        }

        return rex_url::media($file);
    }

    /** Style attribute with the colours and sizes of the popup. */
    public static function style(): string
    {
        $design = self::design();
        $style = '';
        foreach (array_keys(self::COLORS) as $key) {
            $style .= '--sp-' . strtr($key, '_', '-') . ':' . $design[$key] . ';';
        }

        return $style . '--sp-columns:' . $design['columns'] . ';--sp-ratio:' . $design['ratio'] . ';--sp-fit:' . $design['fit'] . ';--sp-radius:' . $design['radius'] . 'px';
    }

    /** Adds the data for the popup once per page. */
    public static function addPopupData(rex_extension_point $ep): string
    {
        $html = (string) $ep->getSubject();
        if (self::$added) {
            return $html;
        }
        self::$added = true;

        $design = self::design();
        $groups = [];
        foreach (self::GROUPS as $group) {
            $groups[$group] = self::text('group_' . $group);
        }
        $sections = [];
        foreach (self::sections() as $s) {
            $sections[$s['id']] = array_intersect_key($s, array_flip(['name', 'number', 'title', 'text', 'group', 'image', 'color', 'hidden']));
        }
        $texts = array_combine(self::TEXTS, array_map(self::text(...), self::TEXTS));
        foreach (['all', 'close', 'empty'] as $key) {
            $texts[$key] = rex_i18n::rawMsg('section_picker_' . $key);
        }
        $data = [
            'style' => self::style(),
            'show' => array_filter(['image' => $design['show_image'], 'text' => $design['show_text'], 'number' => $design['show_number'], 'search' => $design['show_search'], 'groups' => $design['show_groups']]),
            'texts' => $texts,
            'groups' => $groups,
            'sections' => $sections,
        ];

        return $html . '<div class="js-section-picker" hidden data-picker="' . rex_escape(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '"></div>';
    }

    /**
     * @param rex_extension_point<list<string>> $ep
     * @return list<string>
     */
    public static function mediaIsInUse(rex_extension_point $ep): array
    {
        $warning = $ep->getSubject();
        foreach ((array) rex_config::get('section_picker', 'sections', []) as $own) {
            if (($own['image'] ?? '') === $ep->getParam('filename')) {
                $warning[] = '<a href="' . rex_url::backendPage('section_picker/sections') . '">' . rex_i18n::msg('section_picker_title') . '</a>';
                break;
            }
        }

        return $warning;
    }

    /** #rrggbb in lower case or the fallback. */
    public static function color(string $value, string $fallback = ''): string
    {
        $value = strtolower(trim($value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m)) {
            $value = "#$m[1]$m[1]$m[2]$m[2]$m[3]$m[3]";
        }

        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : $fallback;
    }

    /** One line of a settings form. */
    public static function row(string $label, string $control, string $help = '', string $for = ''): string
    {
        return '<div class="form-group sp-row"><label class="control-label"' . ('' !== $for ? ' for="' . $for . '"' : '') . '>' . $label . '</label><div>' . $control
            . ('' !== $help ? '<p class="help-block">' . $help . '</p>' : '') . '</div></div>';
    }

    /** Colour picker with a text field for the value. */
    public static function colorField(string $name, string $id, string $value, string $picker, string $placeholder = ''): string
    {
        return '<span class="sp-color"><input type="color" value="' . rex_escape($picker) . '" aria-label="' . rex_i18n::msg('section_picker_pick_color') . '">'
            . '<input class="form-control" type="text" id="' . $id . '" name="' . $name . '" value="' . rex_escape($value) . '" placeholder="' . rex_escape($placeholder) . '" maxlength="7" spellcheck="false"></span>';
    }

    /** @param array<string, string> $options */
    public static function select(string $name, string $id, array $options, string $value): string
    {
        $html = '';
        foreach ($options as $v => $label) {
            $html .= '<option value="' . rex_escape((string) $v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . rex_escape($label) . '</option>';
        }

        return '<select class="form-control" id="' . $id . '" name="' . $name . '">' . $html . '</select>';
    }

    public static function panel(string $title, string $body, string $buttons = ''): string
    {
        $fragment = new rex_fragment();
        $fragment->setVar('title', $title, false);
        $fragment->setVar('body', $body, false);
        $fragment->setVar('buttons', $buttons, false);

        return $fragment->parse('core/page/section.php');
    }
}
