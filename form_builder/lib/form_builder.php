<?php

/** Forms: stored settings, checks for the editor and the HTML for the website. */
class form_builder
{
    /** Type => icon. */
    public const TYPES = [
        'text' => 'fa-font', 'email' => 'fa-envelope-o', 'tel' => 'fa-phone', 'textarea' => 'fa-align-left', 'number' => 'fa-hashtag', 'date' => 'fa-calendar', 'url' => 'fa-link',
        'select' => 'fa-caret-square-o-down', 'radio' => 'fa-dot-circle-o', 'checkbox' => 'fa-check-square-o', 'accept' => 'fa-check', 'file' => 'fa-paperclip', 'info' => 'fa-header',
    ];
    public const WITH_CHOICES = ['select', 'radio', 'checkbox'];
    public const SETTINGS = [
        'to' => '', 'subject' => '', 'body' => '', 'confirm' => '', 'confirm_subject' => '', 'confirm_body' => '',
        'template' => '', 'confirm_template' => '', 'button' => '', 'success' => '', 'redirect' => '', 'keep' => '',
    ];
    /** Never accepted, whatever is entered in the editor. */
    private const BLOCKED = ['php', 'phtml', 'phar', 'pht', 'phps', 'inc', 'html', 'htm', 'xhtml', 'shtml', 'svg', 'xml', 'js', 'mjs', 'css', 'htaccess', 'cgi', 'pl', 'py', 'rb', 'sh', 'asp', 'aspx', 'jsp', 'exe', 'com', 'bat', 'cmd', 'msi', 'scr', 'vbs', 'ps1', 'jar', 'dll', 'lnk', 'hta', 'reg', 'iso', 'app', 'apk'];

    /** Texts for visitors, in the language of the page. */
    private const TEXTS = [
        'de' => [
            'required' => 'Bitte füllen Sie dieses Feld aus.', 'accept' => 'Bitte bestätigen Sie dieses Feld.', 'email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'url' => 'Bitte geben Sie die Adresse mit https:// ein.', 'number' => 'Bitte geben Sie eine Zahl ein.', 'date' => 'Bitte geben Sie ein gültiges Datum ein.', 'tel' => 'Bitte geben Sie eine gültige Telefonnummer ein.',
            'choice' => 'Bitte wählen Sie eine der Möglichkeiten.', 'long' => 'Dieser Text ist zu lang.', 'check' => 'Bitte prüfen Sie die markierten Felder.',
            'file_type' => '„%s“: Dieser Dateityp ist nicht erlaubt. Erlaubt: %s.', 'file_big' => '„%s“ ist zu groß. Erlaubt sind höchstens %s MB pro Datei.', 'file_many' => 'Bitte wählen Sie höchstens %s Dateien.',
            'file_error' => '„%s“ konnte nicht hochgeladen werden. Bitte versuchen Sie es noch einmal.', 'too_big' => 'Die Dateien sind zusammen zu groß. Bitte senden Sie weniger oder kleinere Dateien (zusammen höchstens %s MB).',
            'file_again' => 'Bitte wählen Sie Ihre Dateien noch einmal aus.', 'expired' => 'Das Formular war zu lange geöffnet. Bitte senden Sie es noch einmal ab.', 'fast' => 'Das ging sehr schnell. Bitte senden Sie das Formular noch einmal ab.',
            'limit' => 'Zu viele Nachrichten in kurzer Zeit. Bitte versuchen Sie es später noch einmal.', 'failed' => 'Ihre Nachricht konnte nicht gesendet werden. Bitte versuchen Sie es noch einmal.',
            'choose' => 'Bitte wählen', 'sending' => 'Wird gesendet …', 'send' => 'Absenden', 'success' => 'Vielen Dank! Ihre Nachricht ist angekommen.', 'empty' => 'Bitte leer lassen', 'hint' => 'Erlaubt: %s, höchstens %s MB pro Datei',
        ],
        'en' => [
            'required' => 'Please fill in this field.', 'accept' => 'Please confirm this field.', 'email' => 'Please enter a valid email address.',
            'url' => 'Please enter the address with https://.', 'number' => 'Please enter a number.', 'date' => 'Please enter a valid date.', 'tel' => 'Please enter a valid phone number.',
            'choice' => 'Please choose one of the options.', 'long' => 'This text is too long.', 'check' => 'Please check the marked fields.',
            'file_type' => '"%s": this file type is not allowed. Allowed: %s.', 'file_big' => '"%s" is too big. The limit is %s MB per file.', 'file_many' => 'Please choose no more than %s files.',
            'file_error' => '"%s" could not be uploaded. Please try again.', 'too_big' => 'The files are too big together. Please send fewer or smaller files (%s MB in total at most).',
            'file_again' => 'Please choose your files again.', 'expired' => 'The form was open for too long. Please send it again.', 'fast' => 'That was very quick. Please send the form again.',
            'limit' => 'Too many messages in a short time. Please try again later.', 'failed' => 'Your message could not be sent. Please try again.',
            'choose' => 'Please choose', 'sending' => 'Sending …', 'send' => 'Send', 'success' => 'Thank you! Your message has arrived.', 'empty' => 'Please leave empty', 'hint' => 'Allowed: %s, up to %s MB per file',
        ],
    ];

    private static bool $assets = false;
    /** @var array<string, int> */
    private static array $shown = [];

    public static function text(string $key, string|int ...$values): string
    {
        $lang = 'de' === substr(rex_clang::getCurrent()->getCode(), 0, 2) ? 'de' : 'en';

        return $values ? vsprintf(self::TEXTS[$lang][$key], $values) : self::TEXTS[$lang][$key];
    }

    // ------------------------------------------------------------------ stored forms

    /** @return list<array<string, mixed>> */
    public static function forms(): array
    {
        return array_map(self::row(...), rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('form_builder') . ' ORDER BY title'));
    }

    /** @return array<string, mixed>|null */
    public static function form(int|string $id): ?array
    {
        $rows = rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('form_builder') . ' WHERE ' . (is_int($id) ? 'id' : 'name') . ' = ?', [$id]);

        return $rows ? self::row($rows[0]) : null;
    }

    private static function row(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['fields'] = json_decode((string) $row['fields'], true) ?: [];
        $row['settings'] = (json_decode((string) $row['settings'], true) ?: []) + self::SETTINGS;

        return $row;
    }

    public static function slug(string $text): string
    {
        $text = strtr(mb_strtolower(trim($text)), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $text), '_');
    }

    /** @return list<string> */
    public static function lines(string $text): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), preg_split('/\R/u', $text) ?: []), static fn ($l) => '' !== $l)));
    }

    /** @return list<string> */
    public static function emails(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/[,;\s]+/', $text) ?: []), static fn ($e) => '' !== $e));
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>|null the saved form
     */
    public static function save(array $data, ?array $old, array &$errors): ?array
    {
        $title = mb_substr(trim((string) ($data['title'] ?? '')), 0, 120);
        // the name is used on pages, so it stays the same
        $name = $old ? $old['name'] : mb_substr(self::slug((string) (($data['name'] ?? '') ?: $title)), 0, 60);
        if ('' === $title || '' === $name) {
            $errors[] = rex_i18n::msg('form_builder_error_title');
        } elseif (!$old && self::form($name)) {
            $errors[] = rex_i18n::msg('form_builder_error_exists', $name);
        }
        $fields = self::clean($data['fields'] ?? [], $errors);
        $settings = [];
        foreach (self::SETTINGS as $key => $default) {
            $value = $data['settings'][$key] ?? $default;
            $settings[$key] = is_scalar($value) ? mb_substr(trim(str_replace("\r", '', (string) $value)), 0, 10000) : $default;
        }
        $emails = self::emails($settings['to']);
        if (!$emails || array_filter($emails, static fn ($e) => !filter_var($e, FILTER_VALIDATE_EMAIL))) {
            $errors[] = rex_i18n::msg('form_builder_error_to');
        }
        $settings['to'] = implode(', ', $emails);
        $settings['keep'] = ctype_digit($settings['keep']) ? (string) min(3650, (int) $settings['keep']) : '';
        $settings['redirect'] = rex_article::get((int) $settings['redirect']) ? (string) (int) $settings['redirect'] : '';
        if ('' !== $settings['confirm'] && !in_array('email', array_column($fields, 'type'), true)) {
            $errors[] = rex_i18n::msg('form_builder_error_confirm');
        }
        if ($errors) {
            return null;
        }
        $sql = rex_sql::factory()->setTable(rex::getTable('form_builder'))
            ->setValue('name', $name)->setValue('title', $title)
            ->setValue('fields', json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))
            ->setValue('settings', json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))
            ->addGlobalUpdateFields();
        $old ? $sql->setWhere(['id' => $old['id']])->update() : $sql->addGlobalCreateFields()->insert();

        return self::form($name);
    }

    /**
     * @param list<string> $errors
     * @return list<array<string, mixed>>
     */
    private static function clean(mixed $fields, array &$errors): array
    {
        $clean = $names = [];
        foreach (is_array($fields) ? $fields : [] as $f) {
            if (!is_array($f) || !isset(self::TYPES[$f['type'] ?? ''])) {
                continue;
            }
            $text = static fn (string $key, int $length = 255): string => is_scalar($f[$key] ?? null) ? mb_substr(trim(str_replace("\r", '', (string) $f[$key])), 0, $length) : '';
            $type = $f['type'];
            $field = ['type' => $type, 'label' => $text('label', 1000), 'name' => 'info' === $type ? '' : $text('name', 60), 'help' => $text('help', 500), 'width' => '50' === $text('width') ? 50 : 100];
            if ('' === $field['label']) {
                $errors[] = rex_i18n::msg('form_builder_error_label');
                continue;
            }
            if ('info' !== $type) {
                // [all], [date] ... are used in the emails
                if (!preg_match('/^[a-z][a-z0-9_]*$/', $field['name']) || in_array($field['name'], form_builder_send::PLACEHOLDERS, true)) {
                    $errors[] = rex_i18n::msg('form_builder_error_name', $field['label']);
                } elseif (isset($names[$field['name']])) {
                    $errors[] = rex_i18n::msg('form_builder_error_double', $field['name']);
                }
                $names[$field['name']] = true;
                $field['required'] = !empty($f['required']);
            }
            if (in_array($type, ['text', 'email', 'tel', 'textarea', 'number', 'url'], true)) {
                $field['placeholder'] = $text('placeholder');
            }
            if (in_array($type, self::WITH_CHOICES, true)) {
                $field['choices'] = $text('choices', 5000);
                if (!self::lines($field['choices'])) {
                    $errors[] = rex_i18n::msg('form_builder_error_choices', $field['label']);
                }
            }
            if ('file' === $type) {
                $ext = array_unique(array_filter(preg_split('/[^a-z0-9]+/', strtolower($text('ext'))) ?: []));
                if ($blocked = array_intersect($ext, self::BLOCKED)) {
                    $errors[] = rex_i18n::msg('form_builder_error_ext', implode(', ', $blocked));
                }
                $field['ext'] = implode(', ', $ext ?: ['pdf', 'jpg', 'jpeg', 'png']);
                $field['mb'] = max(1, min(100, (int) $text('mb') ?: 5));
                $field['max'] = max(1, min(10, (int) $text('max') ?: 1));
            }
            $clean[] = $field;
        }
        if (!$names && !$errors) {
            $errors[] = rex_i18n::msg('form_builder_error_no_fields');
        }

        return $clean;
    }

    // ------------------------------------------------------------------ limits of the server

    public static function bytes(string $value): int
    {
        $number = (float) $value;

        return (int) match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3, 'm' => $number * 1024 ** 2, 'k' => $number * 1024, default => $number,
        };
    }

    /** MB per file: the limit of the form, but never more than the server accepts. */
    public static function fileLimit(array $field): int
    {
        $server = self::bytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX;

        return max(1, (int) min($field['mb'], floor($server / 1024 ** 2)));
    }

    /** Bytes one submission may have in total (0 = no limit). */
    public static function postLimit(): int
    {
        return self::bytes((string) ini_get('post_max_size'));
    }

    // ------------------------------------------------------------------ website

    /** Module input. The values arrive escaped. */
    public static function moduleInput(string $name, string $heading, string $text): string
    {
        $forms = self::forms();
        if (!$forms) {
            return rex_view::info(rex_i18n::msg('form_builder_module_empty'));
        }
        $options = '';
        foreach ($forms as $f) {
            $options .= '<option value="' . $f['name'] . '"' . ($f['name'] === $name ? ' selected' : '') . '>' . rex_escape($f['title']) . '</option>';
        }

        return '<div class="form-group"><label for="fb-m1">' . rex_i18n::msg('form_builder_module_form') . '</label><select class="form-control" id="fb-m1" name="REX_INPUT_VALUE[1]">' . $options . '</select></div>'
            . '<div class="form-group"><label for="fb-m2">' . rex_i18n::msg('form_builder_module_heading') . '</label><input class="form-control" type="text" id="fb-m2" name="REX_INPUT_VALUE[2]" value="' . $heading . '"></div>'
            . '<div class="form-group"><label for="fb-m3">' . rex_i18n::msg('form_builder_module_text') . '</label><textarea class="form-control" rows="4" id="fb-m3" name="REX_INPUT_VALUE[3]">' . $text . '</textarea></div>';
    }

    public static function moduleOutput(string $name, string $heading, string $text): string
    {
        $head = ('' !== $heading ? '<h2>' . rex_escape($heading) . '</h2>' : '') . ('' !== $text ? '<p>' . nl2br(rex_escape($text)) . '</p>' : '');

        return '<section class="light-surface section-pad"><div class="wrapper"><div class="form-builder-box">' . ('' !== $head ? '<div class="form-builder-head">' . $head . '</div>' : '') . self::html($name) . '</div></div></section>';
    }

    /** Replaces [form name] in the text of a page. */
    public static function shortcodes(string $html): string
    {
        if (!str_contains($html, '[form ')) {
            return $html;
        }
        $start = (int) stripos($html, '<body');

        return substr($html, 0, $start) . preg_replace_callback('~<p>\s*\[form ([a-z0-9_]+)\]\s*</p>|\[form ([a-z0-9_]+)\]~', static function (array $m): string {
            $name = '' !== $m[1] ? $m[1] : $m[2];
            return self::form($name) ? self::html($name) : $m[0];
        }, substr($html, $start));
    }

    /** The form as HTML. */
    public static function html(string $name): string
    {
        $form = self::form($name);
        if (!$form) {
            return rex::isBackend() ? rex_view::warning(rex_i18n::msg('form_builder_missing', $name)) : '';
        }
        // the same form twice on a page needs different ids
        self::$shown[$name] = $n = (self::$shown[$name] ?? 0) + 1;
        $id = 'form-' . $name . ($n > 1 ? '-' . $n : '');
        $state = form_builder_send::state($name);
        $s = $form['settings'];
        $html = '';
        if (!self::$assets) {
            self::$assets = true;
            $addon = rex_addon::get('form_builder');
            foreach (['css' => '<link rel="stylesheet" href="%s">', 'js' => '<script src="%s" defer></script>'] as $type => $tag) {
                $html .= sprintf($tag, rex_escape($addon->getAssetsUrl("form_builder.$type") . '?v=' . @filemtime($addon->getAssetsPath("form_builder.$type"))));
            }
        }
        $message = '';
        if ($state['sent']) {
            $message = '<div class="form-builder-message is-success" role="status">' . nl2br(rex_escape($s['success'] ?: self::text('success'))) . '</div>';
        } elseif ('' !== $state['message']) {
            $message = '<div class="form-builder-message is-error" role="alert">' . rex_escape($state['message']) . '</div>';
        }
        $fields = '';
        foreach ($form['fields'] as $f) {
            $fields .= self::fieldHtml($f, $id, $state);
        }
        $upload = in_array('file', array_column($form['fields'], 'type'), true);
        $url = rex::isBackend() ? '#' : rex_getUrl(rex_article::getCurrentId(), rex_clang::getCurrentId(), ['form_builder' => $name], '&');

        return $html . '<form class="form-builder" id="' . $id . '" method="post" action="' . rex_escape($url . ('#' === $url ? '' : '#' . $id)) . '"' . ($upload ? ' enctype="multipart/form-data"' : '')
            . ' data-sending="' . rex_escape(self::text('sending')) . '" data-failed="' . rex_escape(self::text('failed')) . '"'
            . ($upload ? ' data-total="' . self::postLimit() . '" data-total-text="' . rex_escape(self::text('too_big', self::totalMb())) . '"' : '') . '>'
            . '<div class="form-builder-status" tabindex="-1">' . $message . '</div>'
            . '<input type="hidden" name="fb_token" value="' . form_builder_send::token($name) . '">'
            . '<div class="form-builder-extra" aria-hidden="true"><label for="' . $id . '-extra">' . self::text('empty') . '</label><input type="text" id="' . $id . '-extra" name="fb_extra" tabindex="-1" autocomplete="off"></div>'
            . '<div class="form-builder-fields">' . $fields . '</div>'
            . '<button class="button button-orange form-builder-submit" type="submit">' . rex_escape($s['button'] ?: self::text('send')) . '</button></form>';
    }

    public static function totalMb(): int
    {
        return (int) max(1, floor((self::postLimit() ?: 1024 ** 3) / 1024 ** 2));
    }

    /** Escapes a text and turns [Privacy](https://...) or [Privacy](21) into links; a number is the ID of a page. */
    public static function links(string $text): string
    {
        return (string) preg_replace_callback('~\[([^\]\[]+)\]\((\d+|https?://[^\s)]+|/[^\s)]*|mailto:[^\s)]+)\)~', static function (array $m): string {
            $url = ctype_digit($m[2]) ? rex_escape(rex_getUrl((int) $m[2], rex_clang::getCurrentId(), [], '&')) : $m[2];
            return '<a href="' . $url . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
        }, rex_escape($text));
    }

    private static function fieldHtml(array $f, string $formId, array $state): string
    {
        $class = 'form-builder-field' . (50 === $f['width'] ? ' is-half' : '');
        if ('info' === $f['type']) {
            return '<div class="' . $class . ' is-info"><strong>' . self::links($f['label']) . '</strong>' . ('' !== $f['help'] ? '<p>' . nl2br(self::links($f['help'])) . '</p>' : '') . '</div>';
        }
        $id = $formId . '-' . $f['name'];
        $error = $state['errors'][$f['name']] ?? '';
        $value = $state['values'][$f['name']] ?? ('checkbox' === $f['type'] ? [] : '');
        $help = $f['help'];
        if ('file' === $f['type'] && '' === $help) {
            $help = self::text('hint', strtoupper($f['ext']), self::fileLimit($f));
        }
        $described = trim(('' !== $help ? $id . '-help ' : '') . $id . '-error');
        $attr = ' aria-describedby="' . $described . '"' . ('' !== $error ? ' aria-invalid="true"' : '');
        $required = $f['required'] ? ' required' : '';
        $name = 'name="fb[' . $f['name'] . ']"';
        $base = 'id="' . $id . '" ' . $name . $attr . $required . (!empty($f['placeholder']) ? ' placeholder="' . rex_escape($f['placeholder']) . '"' : '');
        $star = $f['required'] ? ' <span class="form-builder-star" aria-hidden="true">*</span>' : '';
        $label = self::links($f['label']) . $star;
        $end = '<p class="form-builder-error" id="' . $id . '-error"' . ('' === $error ? ' hidden' : '') . '>' . rex_escape($error) . '</p>';
        $hint = '' !== $help ? '<p class="form-builder-help" id="' . $id . '-help">' . nl2br(self::links($help)) . '</p>' : '';
        $open = '<div class="' . $class . '" data-field="' . $f['name'] . '">';

        if ('accept' === $f['type']) {
            return $open . '<label class="form-builder-check"><input type="checkbox" id="' . $id . '" ' . $name . ' value="1"' . $attr . $required . ('' !== $value ? ' checked' : '') . '><span>' . $label . '</span></label>' . $hint . $end . '</div>';
        }
        if ('radio' === $f['type'] || 'checkbox' === $f['type']) {
            $options = '';
            foreach (self::lines($f['choices']) as $choice) {
                $on = 'radio' === $f['type'] ? $choice === $value : in_array($choice, (array) $value, true);
                $options .= '<label class="form-builder-check"><input type="' . $f['type'] . '" name="fb[' . $f['name'] . ']' . ('checkbox' === $f['type'] ? '[]' : '') . '" value="' . rex_escape($choice) . '"' . ($on ? ' checked' : '') . ('radio' === $f['type'] ? $required : '') . '><span>' . rex_escape($choice) . '</span></label>';
            }

            return $open . '<fieldset' . $attr . '><legend>' . $label . '</legend>' . $options . '</fieldset>' . $hint . $end . '</div>';
        }
        if ('select' === $f['type']) {
            $input = '<select ' . $base . '><option value="">' . self::text('choose') . '</option>';
            foreach (self::lines($f['choices']) as $choice) {
                $input .= '<option' . ($choice === $value ? ' selected' : '') . '>' . rex_escape($choice) . '</option>';
            }
            $input .= '</select>';
        } elseif ('textarea' === $f['type']) {
            $input = '<textarea ' . $base . ' rows="6" maxlength="' . form_builder_send::MAX_TEXT . '">' . "\n" . rex_escape($value) . '</textarea>';
        } elseif ('file' === $f['type']) {
            $mb = self::fileLimit($f);
            $input = '<input type="file" id="' . $id . '" name="fb_file_' . $f['name'] . '[]"' . $attr . $required . ($f['max'] > 1 ? ' multiple' : '') . ' accept="' . rex_escape('.' . str_replace(', ', ',.', $f['ext'])) . '" data-bytes="' . $mb * 1024 ** 2 . '" data-max="' . $f['max'] . '" data-ext="' . rex_escape($f['ext']) . '"'
                . ' data-big="' . rex_escape(self::text('file_big', '%s', $mb)) . '" data-type="' . rex_escape(self::text('file_type', '%s', $f['ext'])) . '" data-many="' . rex_escape(self::text('file_many', $f['max'])) . '">';
        } else {
            $auto = ['email' => 'email', 'tel' => 'tel', 'url' => 'url'][$f['type']] ?? ('name' === $f['name'] ? 'name' : '');
            $input = '<input type="' . $f['type'] . '" ' . $base . ' value="' . rex_escape($value) . '"' . ('number' === $f['type'] ? ' step="any"' : ' maxlength="' . form_builder_send::MAX_LINE . '"') . ('' !== $auto ? ' autocomplete="' . $auto . '"' : '') . '>';
        }

        return $open . '<label for="' . $id . '">' . $label . '</label>' . $input . $hint . $end . '</div>';
    }
}
