<?php

use FriendsOfRedaxo\MForm;

/** Field groups: every group is stored as a REDAXO module, so editors use it with "Add slice". */
class field_builder
{
    public const MODULE_PREFIX = 'fb_';
    /** Type => icon. */
    public const TYPES = [
        'text' => 'fa-font', 'textarea' => 'fa-align-left', 'richtext' => 'fa-paragraph', 'number' => 'fa-hashtag',
        'image' => 'fa-picture-o', 'gallery' => 'fa-th', 'file' => 'fa-file-o', 'link' => 'fa-link',
        'select' => 'fa-caret-square-o-down', 'true_false' => 'fa-toggle-on', 'color' => 'fa-paint-brush', 'date' => 'fa-calendar',
        'heading' => 'fa-header', 'repeater' => 'fa-repeat',
    ];
    /** Types whose input the browser can check for "required". */
    public const CAN_BE_REQUIRED = ['text', 'textarea', 'richtext', 'number', 'date'];
    /** Types with many buttons: always over the full width. */
    public const FULL_WIDTH = ['link', 'gallery', 'repeater', 'heading'];
    /** Slot 1 holds all simple fields, every repeater has a slot of its own. */
    private const SLOTS = 20;

    /** @var array<string, array<string, mixed>> */
    private static array $types = [];

    /** @return list<array<string, mixed>> */
    public static function groups(): array
    {
        return array_map(self::row(...), rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('field_builder') . ' ORDER BY title'));
    }

    /** @return array<string, mixed>|null */
    public static function group(int|string $id): ?array
    {
        $rows = rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('field_builder') . ' WHERE ' . (is_int($id) ? 'id' : 'name') . ' = ?', [$id]);

        return $rows ? self::row($rows[0]) : null;
    }

    private static function row(array $row): array
    {
        $row['fields'] = json_decode((string) $row['fields'], true) ?: [];
        $row['id'] = (int) $row['id'];
        $row['module_id'] = (int) $row['module_id'];
        $row['auto'] = (bool) $row['auto'];
        $row['unreadable'] = false;
        // the HTML may have been changed directly in the module: that version counts
        $module = $row['module_id'] ? rex_sql::factory()->getArray('SELECT output FROM ' . rex::getTable('module') . ' WHERE id = ?', [$row['module_id']])[0] ?? null : null;
        if ($module) {
            $template = self::templateFrom((string) $module['output']);
            $row['unreadable'] = null === $template;
            if (null !== $template && rtrim($template) !== rtrim((string) $row['template'])) {
                $row['template'] = $template;
                $row['auto'] = false;
            }
        }

        return $row;
    }

    public static function slug(string $text): string
    {
        $text = strtr(mb_strtolower(trim($text)), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $text), '_');
    }

    /**
     * Checks fields that come from the editor or an import file and keeps only known values.
     *
     * @param list<string> $errors
     * @param array<string, int> $slots slots of repeaters that already exist (uid => slot)
     * @return list<array<string, mixed>>
     */
    public static function clean(mixed $fields, array &$errors, array $slots = [], int $level = 0): array
    {
        $clean = $names = [];
        foreach (is_array($fields) ? $fields : [] as $f) {
            if (!is_array($f) || !isset(self::TYPES[$f['type'] ?? ''])) {
                $errors[] = rex_i18n::msg('field_builder_error_type');
                continue;
            }
            $text = static fn (string $key, int $length = 255): string => is_scalar($f[$key] ?? null) ? mb_substr(trim((string) $f[$key]), 0, $length) : '';
            $label = $text('label', 120);
            $name = $text('name', 60);
            if ('heading' === $f['type']) {
                $name = '';
            } elseif (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
                $errors[] = rex_i18n::msg('field_builder_error_name', '' !== $label ? $label : '?');
                continue;
            } elseif (isset($names[$name])) {
                $errors[] = rex_i18n::msg('field_builder_error_double', $name);
                continue;
            }
            if ('' === $label) {
                $errors[] = rex_i18n::msg('field_builder_error_label');
                continue;
            }
            $names[$name] = true;
            $field = [
                'uid' => preg_match('/^[a-z0-9]{6,20}$/', $text('uid')) ? $text('uid') : bin2hex(random_bytes(5)),
                'type' => $f['type'], 'label' => $label, 'name' => $name, 'help' => $text('help'),
                'required' => !empty($f['required']) && in_array($f['type'], self::CAN_BE_REQUIRED, true), 
                // MForm has no default values inside repeaters
                'default' => 0 === $level ? $text('default', 2000) : '',
                'width' => !in_array($f['type'], self::FULL_WIDTH, true) && in_array((int) $text('width'), [50, 33], true) ? (int) $text('width') : 100,
            ];
            if ('select' === $f['type']) {
                $field['choices'] = $text('choices', 5000);
                if (!self::choices($field['choices'])) {
                    $errors[] = rex_i18n::msg('field_builder_error_choices', $label);
                }
            }
            if ('repeater' === $f['type']) {
                if ($level > 1) {
                    $errors[] = rex_i18n::msg('field_builder_error_level');
                    continue;
                }
                $field['button'] = $text('button', 60);
                $field['min'] = max(0, (int) $text('min'));
                $field['max'] = max(0, (int) $text('max'));
                $field['fields'] = self::clean($f['fields'] ?? [], $errors, [], $level + 1);
                if (!$field['fields']) {
                    $errors[] = rex_i18n::msg('field_builder_error_empty_repeater', $label);
                }
                if (0 === $level) {
                    $field['slot'] = $slots[$field['uid']] ?? 0;
                }
            }
            $clean[] = $field;
        }
        if (0 === $level) {
            $clean = self::assignSlots($clean, $errors);
        }

        return $clean;
    }

    /** New repeaters get a free slot; existing ones keep theirs, whatever their position. */
    private static function assignSlots(array $fields, array &$errors): array
    {
        $used = array_filter(array_column($fields, 'slot'));
        foreach ($fields as &$field) {
            if ('repeater' === $field['type'] && !$field['slot']) {
                $free = array_diff(range(2, self::SLOTS), $used);
                if (!$free) {
                    $errors[] = rex_i18n::msg('field_builder_error_slots');
                    break;
                }
                $used[] = $field['slot'] = min($free);
            }
        }

        return $fields;
    }

    /** @return array<string, string> "value : label" per line */
    public static function choices(string $text): array
    {
        $choices = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            if ('' !== trim($line)) {
                $parts = array_map(trim(...), explode(' : ', $line, 2));
                $choices[$parts[0]] = $parts[1] ?? $parts[0];
            }
        }

        return $choices;
    }

    /** Error message if the output code would break the website, otherwise empty. */
    public static function checkCode(string $code): string
    {
        try {
            token_get_all($code, TOKEN_PARSE);
        } catch (ParseError $e) {
            return rex_i18n::msg('field_builder_error_code', (string) $e->getLine(), $e->getMessage());
        }

        return '';
    }

    /**
     * Checks and saves a group and its module.
     *
     * @param array<string, mixed> $data title, name, description, fields, template, auto
     * @param list<string> $errors
     * @return array<string, mixed>|null the saved group
     */
    public static function save(array $data, ?array $old, array &$errors): ?array
    {
        $title = mb_substr(trim((string) ($data['title'] ?? '')), 0, 120);
        // the name is part of the stored module, so it stays the same once the group exists
        $name = $old ? $old['name'] : mb_substr(self::slug((string) (($data['name'] ?? '') ?: $title)), 0, 60);
        if ('' === $title || '' === $name) {
            $errors[] = rex_i18n::msg('field_builder_error_title');
        } elseif (!$old && (self::group($name) || rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('module') . ' WHERE `key` = ?', [self::MODULE_PREFIX . $name]))) {
            $errors[] = rex_i18n::msg('field_builder_error_exists', $name);
        }
        $slots = $old ? array_column(array_filter($old['fields'], static fn ($f) => 'repeater' === $f['type']), 'slot', 'uid') : [];
        $fields = self::clean($data['fields'] ?? [], $errors, $slots);
        if (!$fields && !$errors) {
            $errors[] = rex_i18n::msg('field_builder_error_no_fields');
        }
        $template = str_replace("\r", '', (string) ($data['template'] ?? ''));
        $error = self::checkCode($template) ?: self::checkCode(self::outputCode(['name' => $name, 'fields' => [], 'template' => $template]));
        if ('' !== $error) {
            $errors[] = $error;
        }
        if ($errors) {
            return null;
        }

        $group = ['name' => $name, 'title' => $title, 'fields' => $fields, 'template' => $template, 'module_id' => $old['module_id'] ?? 0];
        $db = rex_sql::factory();
        $db->beginTransaction();
        try {
            $group['module_id'] = self::saveModule($group);
            $sql = rex_sql::factory()->setTable(rex::getTable('field_builder'))
                ->setValue('name', $name)->setValue('title', $title)
                ->setValue('description', mb_substr(trim((string) ($data['description'] ?? '')), 0, 255))
                ->setValue('fields', json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))
                ->setValue('template', $template)->setValue('auto', (int) !empty($data['auto']))
                ->setValue('module_id', $group['module_id'])->addGlobalUpdateFields();
            $old ? $sql->setWhere(['id' => $old['id']])->update() : $sql->addGlobalCreateFields()->insert();
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        self::clearCache($group['module_id']);

        return self::group($name);
    }

    private static function saveModule(array $group): int
    {
        $table = rex::getTable('module');
        $key = self::MODULE_PREFIX . $group['name'];
        $module = rex_sql::factory()->getArray("SELECT id, name FROM $table WHERE `key` = ?", [$key])[0] ?? null;
        $prefix = '';
        if ($module) {
            // keeps the number in front of the name
            $prefix = preg_match('/^\d+\s*·\s*/u', $module['name'], $m) ? $m[0] : '';
        } else {
            $numbers = array_filter(array_map(static fn ($m) => preg_match('/^(\d+)\s*·/u', $m['name'], $n) ? (int) $n[1] : 0, rex_sql::factory()->getArray("SELECT name FROM $table")));
            $prefix = $numbers ? sprintf('%02d · ', max($numbers) + 1) : '';
        }
        $sql = rex_sql::factory()->setTable($table)
            ->setValue('name', $prefix . $group['title'])
            ->setValue('input', self::inputCode($group))
            ->setValue('output', self::outputCode($group))
            ->addGlobalUpdateFields();
        if ($module) {
            $sql->setWhere(['id' => $module['id']])->update();

            return (int) $module['id'];
        }
        $sql->setValue('key', $key)->addGlobalCreateFields()->insert();

        return (int) $sql->getLastId();
    }

    private static function inputCode(array $group): string
    {
        return "<?php\n// Created by the AddOn \"Field Builder\". Please change it there, not here.\necho field_builder::form('{$group['name']}');\n";
    }

    /** One line above and one below the HTML. Everything between them belongs to the user. */
    private static function outputCode(array $group): string
    {
        return "<?php /* Field Builder: change the HTML below, here or in the AddOn */ if (class_exists('field_builder')): field_builder::start('{$group['name']}', REX_SLICE_ID) ?>\n"
            . rtrim($group['template']) . (self::endsInPhp($group['template']) ? "\n?>" : '') . "\n<?php endif /* Field Builder */ ?>\n";
    }

    /** The HTML from the code of a module, null if the lines of the AddOn are missing. Version 1.0 used longer ones. */
    public static function templateFrom(string $output): ?string
    {
        $output = str_replace("\r", '', $output);
        foreach (['~field_builder::start\([^)]*\) \?>\n(.*)\n<\?php endif /\* Field Builder \*/ \?>\s*$~s', '~field_builder_output::start\(array \(.*?\n\), \[[^\n]*\]\);\n\?>\n(.*)\n<\?php field_builder_output::end\(\);\n\}\s*$~s'] as $pattern) {
            if (preg_match($pattern, $output, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /** Called by the module: from here on the_field() and the others print the content of this slice. */
    public static function start(string $name, int $sliceId): void
    {
        self::$types[$name] ??= self::typeMap(self::group($name)['fields'] ?? []);
        $slice = rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId])[0] ?? [];
        $slots = [];
        for ($n = 1; $n <= self::SLOTS; ++$n) {
            $slots[$n] = (string) ($slice['value' . $n] ?? '');
        }
        field_builder_output::section(self::$types[$name], $slots);
    }

    /** Writes the modules of all groups again, for example after an update. Changes made in the module are kept. */
    public static function updateModules(): void
    {
        foreach (self::groups() as $group) {
            if (!$group['module_id'] || $group['unreadable'] || '' !== self::checkCode(self::outputCode($group))) {
                continue;
            }
            self::saveModule($group);
            rex_sql::factory()->setTable(rex::getTable('field_builder'))->setWhere(['id' => $group['id']])->setValue('template', $group['template'])->setValue('auto', (int) $group['auto'])->update();
            self::clearCache($group['module_id']);
        }
    }

    /** @return list<string> code for fields that the HTML does not print yet */
    public static function unprinted(array $fields, string $template, bool $sub = false): array
    {
        $list = [];
        foreach ($fields as $f) {
            if ('heading' === $f['type']) {
                continue;
            }
            if (!preg_match('/[\'"]' . $f['name'] . '[\'"]/', $template)) {
                $list[] = 'repeater' === $f['type'] ? "<?php while (have_rows('{$f['name']}')): the_row(); ?> … <?php endwhile ?>" : '<?php ' . ($sub ? 'the_sub_field' : 'the_field') . "('{$f['name']}') ?>";
            } elseif ('repeater' === $f['type']) {
                array_push($list, ...self::unprinted($f['fields'], $template, true));
            }
        }

        return $list;
    }

    private static function endsInPhp(string $code): bool
    {
        $open = false;
        foreach (token_get_all($code) as $token) {
            if (is_array($token) && in_array($token[0], [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], true)) {
                $open = true;
            } elseif (is_array($token) && T_CLOSE_TAG === $token[0]) {
                $open = false;
            }
        }

        return $open;
    }

    /** @return array<string, array{type: string, default?: string, slot?: int, fields?: array<string, mixed>}> what the output needs to know */
    private static function typeMap(array $fields): array
    {
        $map = [];
        foreach ($fields as $f) {
            if ('heading' !== $f['type']) {
                $choices = 'select' === $f['type'] ? array_map(strval(...), array_keys(self::choices($f['choices']))) : [];
                // what the form shows as long as nothing was chosen
                $map[$f['name']] = ['type' => $f['type']] + ($choices ? ['default' => in_array($f['default'], $choices, true) ? $f['default'] : $choices[0]] : []) + (isset($f['slot']) ? ['slot' => $f['slot']] : []) + (isset($f['fields']) ? ['fields' => self::typeMap($f['fields'])] : []);
            }
        }

        return $map;
    }

    /** Only the pages with this section are built again. */
    private static function clearCache(int $moduleId): void
    {
        foreach (rex_sql::factory()->getArray('SELECT DISTINCT article_id, clang_id FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ?', [$moduleId]) as $row) {
            rex_article_cache::delete((int) $row['article_id'], (int) $row['clang_id']);
        }
    }

    /** Number of slices that use the group. */
    public static function usage(array $group): int
    {
        return $group['module_id'] ? (int) rex_sql::factory()->getArray('SELECT COUNT(*) c FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ?', [$group['module_id']])[0]['c'] : 0;
    }

    /** Deletes a group and its module, but never one that is in use. */
    public static function delete(array $group): bool
    {
        if (self::usage($group)) {
            return false;
        }
        rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('module') . ' WHERE id = ? AND `key` = ?', [$group['module_id'], self::MODULE_PREFIX . $group['name']]);
        rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('field_builder') . ' WHERE id = ?', [$group['id']]);

        return true;
    }

    /** @param list<array<string, mixed>> $groups */
    public static function export(array $groups): string
    {
        $list = array_map(static fn ($g) => array_intersect_key($g, array_flip(['name', 'title', 'description', 'fields', 'template', 'auto'])), $groups);

        return json_encode(['field_builder' => 1, 'groups' => $list], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<string> $errors
     * @return list<string> titles of the imported groups
     */
    public static function import(string $json, array &$errors): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || 1 !== ($data['field_builder'] ?? null) || !is_array($data['groups'] ?? null)) {
            $errors[] = rex_i18n::msg('field_builder_error_file');

            return [];
        }
        $done = [];
        foreach ($data['groups'] as $group) {
            $problems = [];
            $group = is_array($group) ? $group : [];
            $group['name'] = self::slug(is_string($group['name'] ?? null) ? $group['name'] : '');
            // a group that exists here keeps its slots, so content that was already entered stays readable
            if ($saved = self::save($group, '' !== $group['name'] ? self::group($group['name']) : null, $problems)) {
                $done[] = $saved['title'];
            } else {
                $errors[] = '<b>' . rex_escape((string) ($group['title'] ?? $group['name'])) . '</b>: ' . implode(' ', $problems);
            }
        }

        return $done;
    }

    // ------------------------------------------------------------------ form for editors

    /** Form of a group for the module input. */
    public static function form(string $name): string
    {
        $group = self::group($name);
        if (!$group) {
            return rex_view::error(rex_i18n::msg('field_builder_error_missing', $name));
        }

        return '<div class="fb-input">' . self::build($group['fields'], '1.')->show() . '</div>';
    }

    private static function build(array $fields, string $prefix): MForm
    {
        $form = MForm::factory();
        foreach ($fields as $f) {
            if ($f['width'] < 100) {
                $column = MForm::factory();
                self::addField($column, $f, $prefix);
                $form->addColumnElement(50 === $f['width'] ? 6 : 4, $column);
            } else {
                self::addField($form, $f, $prefix);
            }
        }

        return $form;
    }

    private static function addField(MForm $form, array $f, string $prefix): void
    {
        $id = $prefix . $f['name'];
        $label = rex_escape($f['label']);
        $attributes = ['label' => $label . ($f['required'] ? ' *' : '')] + ('' !== $f['help'] ? ['notice' => rex_escape($f['help'])] : []);
        $input = $attributes + ($f['required'] ? ['required' => 'required'] : []);
        $default = '' !== $f['default'] ? $f['default'] : null;
        match ($f['type']) {
            'text' => $form->addTextField($id, $input, $default),
            'textarea' => $form->addTextAreaField($id, $input + ['rows' => '4'], $default),
            'richtext' => $form->addTextAreaField($id, ['notice' => ltrim(rex_escape($f['help']) . ' ' . rex_i18n::msg('field_builder_markdown'))] + $input + ['rows' => '8'], $default),
            'number' => $form->addInputField('number', $id, $input + ['step' => 'any'], $default),
            'date' => $form->addInputField('date', $id, $input, $default),
            'color' => $form->addInputField('color', $id, $input, $default ?? '#004f99'),
            'image' => $form->addMFormMediaField($id, ['types' => 'jpg,jpeg,png,webp,gif,svg,avif', 'preview' => '1'], null, $attributes),
            'file' => $form->addMFormMediaField($id, null, null, $attributes),
            'gallery' => $form->addImagelistField($id, null, null, $attributes),
            'link' => $form->addCustomLinkField($id, $attributes + ['data-intern' => 'enable', 'data-extern' => 'enable', 'data-media' => 'enable', 'data-mailto' => 'enable', 'data-tel' => 'enable']),
            'select' => $form->addSelectField($id, self::choices($f['choices']), $attributes, 1, $default),
            'true_false' => $form->addToggleCheckboxField($id, ['1' => rex_i18n::msg('field_builder_yes')], $attributes, $default),
            'heading' => $form->addHeadline($label),
            'repeater' => $form->addRepeaterElement('1.' === $prefix ? $f['slot'] : $f['name'], self::build($f['fields'], ''), true, true, array_filter([
                'label' => $label, 'btn_text' => rex_escape($f['button']) ?: rex_i18n::msg('field_builder_add_row'),
                'min' => $f['min'], 'max' => $f['max'], 'copy_paste' => false,
            ], static fn ($v) => 0 !== $v)),
        };
    }
}
