<?php

/** Designs for the emails. Built with tables and inline styles, because Outlook and others need that. */
class form_builder_template
{
    public const LAYOUTS = ['line', 'card', 'banner', 'html'];
    public const DEFAULTS = ['title' => '', 'layout' => 'card', 'logo' => '', 'logo_width' => '180', 'accent' => '#004f99', 'background' => '#f3f6fb', 'header' => '[form]', 'footer' => '', 'html' => ''];
    /** Mail programs do not show SVG or WebP reliably. */
    public const IMAGES = ['jpg', 'jpeg', 'png', 'gif'];

    /** @return array<string, array<string, string>> name => template */
    public static function all(): array
    {
        $templates = rex_config::get('form_builder', 'templates');
        if (!is_array($templates)) {
            $footer = rex::getServerName();
            $templates = [
                'classic' => ['title' => 'Classic', 'layout' => 'card', 'footer' => $footer],
                'modern' => ['title' => 'Modern', 'layout' => 'banner', 'footer' => $footer],
                'simple' => ['title' => 'Simple', 'layout' => 'line', 'footer' => $footer],
            ];
        }

        return array_map(static fn ($t) => $t + self::DEFAULTS, $templates);
    }

    /** @return array<string, string>|null */
    public static function get(string $name): ?array
    {
        return self::all()[$name] ?? null;
    }

    /** @return array<string, string> only known values, always usable */
    public static function clean(array $data): array
    {
        $t = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $data[$key] ?? $default;
            $t[$key] = is_scalar($value) ? trim(str_replace("\r", '', (string) $value)) : $default;
        }
        $t['title'] = mb_substr($t['title'], 0, 80);
        $t['header'] = mb_substr($t['header'], 0, 200);
        $t['footer'] = mb_substr($t['footer'], 0, 2000);
        $t['html'] = mb_substr($t['html'], 0, 100000);
        $t['layout'] = in_array($t['layout'], self::LAYOUTS, true) ? $t['layout'] : 'card';
        foreach (['accent', 'background'] as $key) {
            $t[$key] = preg_match('/^#[0-9a-f]{6}$/i', $t[$key]) ? strtolower($t[$key]) : self::DEFAULTS[$key];
        }
        $t['logo_width'] = (string) max(40, min(500, (int) $t['logo_width'] ?: 180));

        return $t;
    }

    /**
     * @param list<string> $errors
     * @return string|null name of the saved template
     */
    public static function save(string $name, array $data, array &$errors): ?string
    {
        $all = self::all();
        $t = self::clean($data);
        if ('' === $t['title']) {
            $errors[] = rex_i18n::msg('form_builder_error_title');
        }
        if ('' !== $t['logo'] && !self::logoFile($t)) {
            $errors[] = rex_i18n::msg('form_builder_error_logo');
        }
        if ('html' === $t['layout'] && !str_contains($t['html'], '[content]')) {
            $errors[] = rex_i18n::msg('form_builder_error_content');
        }
        if ($errors) {
            return null;
        }
        if (!isset($all[$name])) {
            $base = form_builder::slug($t['title']) ?: 'template';
            for ($name = $base, $n = 2; isset($all[$name]); ++$n) {
                $name = $base . '_' . $n;
            }
        }
        rex_config::set('form_builder', 'templates', array_replace($all, [$name => $t]));

        return $name;
    }

    public static function delete(string $name): void
    {
        rex_config::set('form_builder', 'templates', array_diff_key(self::all(), [$name => 1]));
    }

    /** Path of the logo, empty if there is none that mail programs can show. */
    public static function logoFile(array $t): string
    {
        $media = '' !== $t['logo'] ? rex_media::get($t['logo']) : null;

        return $media && in_array(strtolower($media->getExtension()), self::IMAGES, true) && is_file(rex_path::media($t['logo'])) ? rex_path::media($t['logo']) : '';
    }

    /**
     * Puts the text of an email into the design.
     *
     * @param array<string, string> $values placeholders with escaped HTML
     * @param string $logo address of the logo: cid:logo in emails, a normal one in the preview
     */
    public static function render(?array $t, string $content, array $values, string $logo): string
    {
        $font = "font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#1d222b";
        $open = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light only"></head>';
        if (!$t) {
            return $open . '<body style="margin:0;padding:24px;' . $font . '"><div style="max-width:640px">' . $content . '</div></body></html>';
        }
        $tag = '' !== $logo ? '<img src="' . rex_escape($logo) . '" width="' . $t['logo_width'] . '" alt="' . rex_escape(rex::getServerName()) . '" style="display:block;width:' . $t['logo_width'] . 'px;max-width:100%;height:auto;border:0">' : '';
        $text = static fn (string $s): string => strtr(nl2br(rex_escape($s), false), $values);
        $header = $text($t['header']);
        $footer = $text($t['footer']);
        if ('html' === $t['layout']) {
            return strtr($t['html'], ['[content]' => $content, '[logo]' => $tag, '[header]' => $header, '[footer]' => $footer, '[accent]' => $t['accent'], '[background]' => $t['background'], '[site]' => rex_escape(rex::getServerName())] + $values);
        }

        $row = static fn (string $html, string $style, string $attr = ''): string => '' === $html ? '' : '<tr><td ' . $attr . ' style="' . $style . '">' . $html . '</td></tr>';
        $bg = $t['background'];
        $accent = $t['accent'];
        $title = "margin:0;font-family:Arial,Helvetica,sans-serif;font-size:22px;line-height:1.3;font-weight:bold";
        $small = 'font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#5a606c';
        $heading = static fn (string $color, string $gap): string => '' !== $header ? '<h1 style="' . $title . ';color:' . $color . ($gap ? ';padding-top:' . $gap : '') . '">' . $header . '</h1>' : '';
        if ('banner' === $t['layout']) {
            $on = self::textOn($accent);
            $rows = $row($tag . $heading($on, '' !== $tag ? '18px' : ''), 'padding:28px 32px;background:' . $accent, 'bgcolor="' . $accent . '"') . $row($content, 'padding:28px 32px 32px;background:#ffffff;' . $font, 'bgcolor="#ffffff"');
        } elseif ('card' === $t['layout']) {
            $rows = $row($tag, 'padding:0 0 20px') . $row($heading('#1d222b', '') . '<div style="padding-top:16px">' . $content . '</div>', 'padding:28px 32px 32px;background:#ffffff;border-top:4px solid ' . $accent . ';' . $font, 'bgcolor="#ffffff"');
        } else {
            $bg = '#ffffff';
            $rows = $row($tag . $heading('#1d222b', '' !== $tag ? '18px' : ''), 'padding:0 0 16px;border-bottom:3px solid ' . $accent) . $row($content, 'padding:22px 0;' . $font);
        }
        $rows .= $row($footer, 'line' === $t['layout'] ? 'padding:16px 0 0;border-top:1px solid #e3e6ea;' . $small : 'padding:20px 32px 0;' . $small);

        return $open . '<body style="margin:0;padding:0;background:' . $bg . '"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $bg . '" style="background:' . $bg . '"><tr><td align="center" style="padding:32px 12px">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;text-align:left">' . $rows . '</table></td></tr></table></body></html>';
    }

    /** Example for own HTML. */
    public static function starter(): string
    {
        return <<<'HTML'
            <!DOCTYPE html>
            <html>
            <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
            <body style="margin:0;padding:24px;background:[background];font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1d222b">
              <table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff">
                <tr><td style="padding:24px 32px;border-bottom:4px solid [accent]">[logo]<h1 style="margin:0;font-size:22px">[header]</h1></td></tr>
                <tr><td style="padding:24px 32px">[content]</td></tr>
                <tr><td style="padding:16px 32px;font-size:13px;color:#5a606c">[footer]</td></tr>
              </table>
            </body>
            </html>
            HTML;
    }

    /** Black or white, whichever is easier to read on the colour. */
    private static function textOn(string $color): string
    {
        $l = 0.0;
        foreach ([[1, .2126], [3, .7152], [5, .0722]] as [$i, $weight]) {
            $c = hexdec(substr($color, $i, 2)) / 255;
            $l += $weight * ($c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4);
        }

        return 1.05 / ($l + .05) >= ($l + .05) / .05 ? '#ffffff' : '#000000';
    }

    /** The template with example content, as shown in the preview and in the test email. */
    public static function example(array $t, string $logo): string
    {
        $rows = '';
        foreach (['tpl_name' => 'Max Muster', 'tpl_email' => 'max@example.com', 'tpl_message' => rex_i18n::rawMsg('form_builder_example_message')] as $key => $value) {
            $rows .= form_builder_send::mailRow(rex_i18n::rawMsg('form_builder_' . $key), $value);
        }
        $values = ['[form]' => rex_i18n::msg('form_builder_tpl_contact'), '[name]' => 'Max Muster', '[email]' => 'max@example.com', '[date]' => date('d.m.Y H:i'), '[id]' => '1', '[page]' => rex_escape(rex::getServer())];
        $values['[all]'] = $table = form_builder_send::mailTable($rows);

        return self::render($t, $table, $values, $logo);
    }
}
