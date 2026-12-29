<?php

/** A submitted form: checks, attachments, storage and emails. Messages are stored before the email is sent. */
class form_builder_send
{
    public const PLACEHOLDERS = ['all', 'date', 'page', 'form', 'id'];
    public const MAX_LINE = 250;
    public const MAX_TEXT = 10000;
    private const MIN_SECONDS = 2;
    private const MAX_SECONDS = 86400;
    private const PER_HOUR = 30;
    /** Mail servers often refuse more; bigger files stay in the backend and the email says so. */
    private const MAX_ATTACHMENTS = 15 * 1024 * 1024;

    /** @var array<string, array{values: array<string, mixed>, errors: array<string, string>, message: string, sent: bool}> */
    private static array $states = [];

    /** @return array{values: array<string, mixed>, errors: array<string, string>, message: string, sent: bool} */
    public static function state(string $name): array
    {
        return self::$states[$name] ?? ['values' => [], 'errors' => [], 'message' => '', 'sent' => !rex::isBackend() && $name === rex_get('form_sent', 'string')];
    }

    // ------------------------------------------------------------------ spam protection without cookies

    public static function token(string $name, ?int $time = null): string
    {
        $time ??= time();

        return $time . '.' . hash_hmac('sha256', $name . '|' . $time, (string) rex_config::get('form_builder', 'secret'));
    }

    /** Empty if the token is fine, otherwise the key of the message. */
    private static function checkToken(string $name, string $token): string
    {
        $time = (int) $token;
        if (!hash_equals(self::token($name, $time), $token)) {
            return 'expired';
        }
        $age = time() - $time;

        return $age < self::MIN_SECONDS ? 'fast' : ($age > self::MAX_SECONDS ? 'expired' : '');
    }

    // ------------------------------------------------------------------ request

    public static function handle(): void
    {
        $name = rex_get('form_builder', 'string');
        if ('' === $name || 'post' !== rex_request_method() || !$form = form_builder::form($name)) {
            return;
        }
        $ajax = '' !== rex_server('HTTP_X_FORM_BUILDER', 'string');
        try {
            $state = self::process($form);
        } catch (Throwable $e) {
            rex_logger::logException($e);
            $state = ['values' => [], 'errors' => [], 'message' => form_builder::text('failed'), 'sent' => false];
        }
        $redirect = (int) $form['settings']['redirect'];
        $redirect = $state['sent'] && $redirect && rex_article::get($redirect)?->isOnline() ? rex_getUrl($redirect, rex_clang::getCurrentId(), [], '&') : '';
        if ($ajax) {
            rex_response::cleanOutputBuffers();
            rex_response::sendCacheControl('no-store');
            rex_response::sendJson([
                'ok' => $state['sent'], 'errors' => (object) $state['errors'], 'redirect' => $redirect, 'token' => self::token($name),
                'message' => $state['sent'] ? ($form['settings']['success'] ?: form_builder::text('success')) : $state['message'],
            ]);
            exit;
        }
        if ($state['sent']) {
            rex_response::sendRedirect('' !== $redirect ? $redirect : rex_getUrl(rex_article::getCurrentId(), rex_clang::getCurrentId(), ['form_sent' => $name], '&') . '#form-' . $name);
        }
        self::$states[$name] = $state;
    }

    private static function process(array $form): array
    {
        $fail = static fn (string $key, array $values = [], string|int ...$args): array => ['values' => $values, 'errors' => [], 'message' => form_builder::text($key, ...$args), 'sent' => false];
        // PHP drops everything if a submission is bigger than post_max_size
        if (!$_POST) {
            return $fail('too_big', [], form_builder::totalMb());
        }
        $errors = [];
        $values = self::values($form['fields'], $errors);
        $files = self::files($form['fields'], $errors);
        if ('' !== $problem = self::checkToken($form['name'], rex_post('fb_token', 'string'))) {
            return $fail($problem, $values);
        }
        if ($errors) {
            $message = form_builder::text('check');
            // browsers never keep chosen files when the page is loaded again
            if ($files && '' === rex_server('HTTP_X_FORM_BUILDER', 'string')) {
                $message .= ' ' . form_builder::text('file_again');
            }
            return ['values' => $values, 'errors' => $errors, 'message' => $message, 'sent' => false];
        }

        $sql = rex_sql::factory();
        $table = rex::getTable('form_builder_message');
        $ip = hash_hmac('sha256', rex_server('REMOTE_ADDR', 'string'), (string) rex_config::get('form_builder', 'secret'));
        $count = $sql->getArray("SELECT COUNT(*) c FROM $table WHERE iphash = ? AND createdate > ?", [$ip, date('Y-m-d H:i:s', time() - 3600)])[0]['c'];
        if ($count >= self::PER_HOUR) {
            return $fail('limit', $values);
        }

        $data = [];
        $email = '';
        foreach ($form['fields'] as $f) {
            if ('info' === $f['type'] || 'file' === $f['type']) {
                continue;
            }
            $value = $values[$f['name']];
            if ('email' === $f['type'] && '' === $email) {
                $email = $value;
            }
            $data[] = ['name' => $f['name'], 'type' => $f['type'], 'label' => self::plain($f['label']), 'value' => is_array($value) ? implode(', ', $value) : ('accept' === $f['type'] && '' !== $value ? '✓' : $value)];
        }
        // a robot filled in the hidden field: keep the message, but send nothing
        $spam = '' !== rex_post('fb_extra', 'string');
        $stored = self::storeFiles($files);
        try {
            $sql->setTable($table)->setValue('form', $form['name'])->setValue('createdate', date('Y-m-d H:i:s'))->setValue('lang', rex_clang::getCurrent()->getCode())
                ->setValue('page', mb_substr(self::pageUrl(), 0, 500))->setValue('email', $email)->setValue('iphash', $ip)
                ->setValue('data', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE))
                ->setValue('files', json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE))
                ->setValue('status', $spam ? 'spam' : 'new')->insert();
        } catch (Throwable $e) {
            self::deleteFiles($stored);
            throw $e;
        }
        $id = (int) $sql->getLastId();
        if (!$spam) {
            self::deliver($id);
            self::confirm($form, $id);
        }
        self::cleanUp();

        return ['values' => [], 'errors' => [], 'message' => '', 'sent' => true];
    }

    /** Label without link code. */
    private static function plain(string $label): string
    {
        return (string) preg_replace('~\[([^\]\[]+)\]\([^)]*\)~', '$1', $label);
    }

    private static function pageUrl(): string
    {
        $id = rex_article::getCurrentId();

        return rex_addon::get('yrewrite')->isAvailable() ? rex_yrewrite::getFullUrlByArticleId($id, rex_clang::getCurrentId()) : rtrim(rex::getServer(), '/') . '/' . ltrim(rex_getUrl($id, rex_clang::getCurrentId(), [], '&'), './');
    }

    /** @return array<string, mixed> */
    private static function values(array $fields, array &$errors): array
    {
        $post = rex_post('fb', 'array', []);
        $values = [];
        foreach ($fields as $f) {
            if ('info' === $f['type'] || 'file' === $f['type']) {
                continue;
            }
            $raw = $post[$f['name']] ?? '';
            if ('checkbox' === $f['type']) {
                $value = array_values(array_intersect(form_builder::lines($f['choices']), array_filter(is_array($raw) ? $raw : [], is_string(...))));
            } else {
                $value = is_string($raw) ? trim(str_replace("\0", '', mb_scrub($raw))) : '';
                if ('textarea' !== $f['type']) {
                    $value = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', $value);
                }
            }
            $values[$f['name']] = $value;
            if ('' === $value || [] === $value) {
                if ($f['required']) {
                    $errors[$f['name']] = form_builder::text('accept' === $f['type'] ? 'accept' : 'required');
                }
                continue;
            }
            $error = match ($f['type']) {
                'email' => !filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 200,
                'url' => !filter_var($value, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $value),
                'number' => !is_numeric($value),
                'tel' => !preg_match('~^[+0-9][0-9 ()/.\-]{3,}$~', $value),
                'date' => !($d = DateTime::createFromFormat('!Y-m-d', $value)) || $d->format('Y-m-d') !== $value,
                default => false,
            };
            if ($error) {
                $errors[$f['name']] = form_builder::text($f['type']);
            } elseif (in_array($f['type'], ['select', 'radio'], true) && !in_array($value, form_builder::lines($f['choices']), true)) {
                $errors[$f['name']] = form_builder::text('choice');
            } elseif (is_string($value) && mb_strlen($value) > ('textarea' === $f['type'] ? self::MAX_TEXT : self::MAX_LINE)) {
                $errors[$f['name']] = form_builder::text('long');
            }
        }

        return $values;
    }

    // ------------------------------------------------------------------ attachments

    /** @return list<array{field: string, name: string, tmp: string, size: int}> */
    private static function files(array $fields, array &$errors): array
    {
        $files = [];
        foreach ($fields as $f) {
            if ('file' !== $f['type']) {
                continue;
            }
            $u = $_FILES['fb_file_' . $f['name']] ?? null;
            $count = 0;
            foreach (is_array($u['name'] ?? null) ? $u['name'] : [] as $i => $original) {
                if (!is_string($original) || UPLOAD_ERR_NO_FILE === $u['error'][$i]) {
                    continue;
                }
                ++$count;
                $name = self::fileName($original);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $mb = form_builder::fileLimit($f);
                $error = match (true) {
                    in_array($u['error'][$i], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true), $u['size'][$i] > $mb * 1024 ** 2 => form_builder::text('file_big', $name, $mb),
                    UPLOAD_ERR_OK !== $u['error'][$i], !is_uploaded_file($u['tmp_name'][$i]), 0 === $u['size'][$i] => form_builder::text('file_error', $name),
                    !in_array($ext, explode(', ', $f['ext']), true), !self::contentFits($u['tmp_name'][$i], $ext) => form_builder::text('file_type', $name, $f['ext']),
                    default => '',
                };
                if (UPLOAD_ERR_OK !== $u['error'][$i] && '' !== $error) {
                    rex_logger::factory()->warning('Form upload failed, PHP error code {code}', ['code' => $u['error'][$i]]);
                }
                if ('' !== $error) {
                    $errors[$f['name']] = $error;
                    continue;
                }
                $files[] = ['field' => $f['name'], 'name' => $name, 'tmp' => $u['tmp_name'][$i], 'size' => (int) $u['size'][$i]];
            }
            if ($count > $f['max']) {
                $errors[$f['name']] = form_builder::text('file_many', $f['max']);
            } elseif (!$count && $f['required']) {
                $errors[$f['name']] = form_builder::text('required');
            }
        }

        return $files;
    }

    private static function fileName(string $name): string
    {
        $name = trim((string) preg_replace('~[\x00-\x1f\x7f<>:"/\\\\|?*\x{202a}-\x{202e}\x{2066}-\x{2069}]+~u', '_', mb_scrub(basename(str_replace('\\', '/', $name)))), " .");
        $ext = pathinfo($name, PATHINFO_EXTENSION);

        return mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 100) . ('' !== $ext ? '.' . $ext : '');
    }

    /** The content has to match the extension, so a renamed program is refused. */
    private static function contentFits(string $file, string $ext): bool
    {
        $mime = (string) rex_file::mimeType($file);
        $known = [
            'pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
            'zip' => ['application/zip', 'application/x-zip-compressed'], 'txt' => ['text/'], 'csv' => ['text/', 'application/csv'],
        ];
        if (isset($known[$ext])) {
            return (bool) array_filter($known[$ext], static fn ($m) => str_starts_with($mime, $m)) && !in_array($mime, ['text/html', 'text/x-php'], true);
        }

        return !preg_match('~^(text/(html|x-php|x-shellscript|javascript)|image/svg|application/(x-(dosexec|executable|sharedlib|mach-binary|php|httpd-php|msdownload|msi)|vnd\.microsoft\.portable-executable|javascript))~', $mime);
    }

    public static function folder(): string
    {
        return rex_path::addonData('form_builder', 'files/');
    }

    /** @return list<array{field: string, name: string, file: string, size: int}> */
    private static function storeFiles(array $files): array
    {
        $stored = [];
        foreach ($files as $f) {
            // random name without extension, outside of the public folders
            $file = date('Y-m') . '/' . bin2hex(random_bytes(16));
            if (!rex_dir::create(dirname(self::folder() . $file)) || !move_uploaded_file($f['tmp'], self::folder() . $file)) {
                self::deleteFiles($stored);
                throw new rex_exception('The folder ' . self::folder() . ' is not writable.');
            }
            $stored[] = ['field' => $f['field'], 'name' => $f['name'], 'file' => $file, 'size' => $f['size']];
        }

        return $stored;
    }

    private static function deleteFiles(array $files): void
    {
        foreach ($files as $f) {
            rex_file::delete(self::folder() . $f['file']);
        }
    }

    // ------------------------------------------------------------------ messages

    /** @return array<string, mixed>|null */
    public static function message(int $id): ?array
    {
        $row = rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('form_builder_message') . ' WHERE id = ?', [$id])[0] ?? null;

        return $row ? ['data' => json_decode((string) $row['data'], true) ?: [], 'files' => json_decode((string) $row['files'], true) ?: []] + $row : null;
    }

    public static function delete(int $id): void
    {
        if ($m = self::message($id)) {
            self::deleteFiles($m['files']);
            rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('form_builder_message') . ' WHERE id = ?', [$id]);
        }
    }

    /** Deletes old messages as set in each form. A message whose email failed is kept. */
    public static function cleanUp(): void
    {
        $table = rex::getTable('form_builder_message');
        foreach (form_builder::forms() as $form) {
            if ('' !== $form['settings']['keep']) {
                foreach (rex_sql::factory()->getArray("SELECT id FROM $table WHERE form = ? AND status IN ('sent', 'spam') AND createdate <= ?", [$form['name'], date('Y-m-d H:i:s', time() - 86400 * (int) $form['settings']['keep'])]) as $row) {
                    self::delete((int) $row['id']);
                }
            }
        }
        rex_sql::factory()->setQuery("UPDATE $table SET iphash = '' WHERE iphash != '' AND createdate < ?", [date('Y-m-d H:i:s', time() - 86400)]);
    }

    // ------------------------------------------------------------------ emails

    /** Sends the message to the recipients of the form and notes the result. */
    public static function deliver(int $id): bool
    {
        $m = self::message($id);
        $form = $m ? form_builder::form($m['form']) : null;
        if (!$form) {
            return false;
        }
        $error = '';
        try {
            $s = $form['settings'];
            $mail = new rex_mailer();
            $mail->Timeout = 20;
            foreach (form_builder::emails($s['to']) as $to) {
                $mail->addAddress($to);
            }
            // the visitor is only the reply address: mails "from" foreign addresses end up as spam
            if ('' !== $m['email']) {
                $mail->addReplyTo($m['email']);
            }
            $note = '';
            if (array_sum(array_column($m['files'], 'size')) > self::MAX_ATTACHMENTS) {
                $note = rex_i18n::rawMsg('form_builder_mail_big');
            } else {
                foreach ($m['files'] as $f) {
                    if (!$mail->addAttachment(self::folder() . $f['file'], $f['name'])) {
                        $note = rex_i18n::rawMsg('form_builder_mail_missing', $f['name']);
                    }
                }
            }
            self::fill($mail, $s['subject'] ?: '[form]', $s['body'] ?: '[all]', $form, $m, $note, $s['template']);
            if (!$mail->send()) {
                $error = $mail->ErrorInfo ?: 'unknown error';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        if ('' !== $error) {
            rex_logger::factory()->warning('Form message {id}: email not sent: {error}', ['id' => $id, 'error' => $error]);
        }
        rex_sql::factory()->setTable(rex::getTable('form_builder_message'))->setWhere(['id' => $id])
            ->setValue('status', '' === $error ? 'sent' : 'failed')->setValue('error', $error)->update();

        return '' === $error;
    }

    /** Confirmation for the visitor; at most 3 per address and day, so nobody can be flooded through the form. */
    private static function confirm(array $form, int $id): void
    {
        $s = $form['settings'];
        $m = self::message($id);
        if ('' === $s['confirm'] || !$m || '' === $m['email'] || 'sent' !== $m['status']) {
            return;
        }
        $count = rex_sql::factory()->getArray('SELECT COUNT(*) c FROM ' . rex::getTable('form_builder_message') . ' WHERE email = ? AND createdate > ?', [$m['email'], date('Y-m-d H:i:s', time() - 86400)])[0]['c'];
        if ($count > 3) {
            return;
        }
        try {
            $mail = new rex_mailer();
            $mail->Timeout = 20;
            $mail->addAddress($m['email']);
            $mail->addReplyTo(form_builder::emails($s['to'])[0]);
            $mail->addCustomHeader('Auto-Submitted', 'auto-replied');
            self::fill($mail, $s['confirm_subject'] ?: rex::getServerName(), $s['confirm_body'] ?: form_builder::text('success'), $form, $m, '', $s['confirm_template']);
            if (!$mail->send()) {
                rex_logger::factory()->warning('Form message {id}: confirmation not sent: {error}', ['id' => $id, 'error' => $mail->ErrorInfo]);
            }
        } catch (Throwable $e) {
            rex_logger::logException($e);
        }
    }

    /** Subject and text with placeholders such as [name]. Input of visitors is always inserted as plain text. */
    private static function fill(rex_mailer $mail, string $subject, string $body, array $form, array $m, string $note, string $template): void
    {
        $text = ['[form]' => $form['title'], '[id]' => (string) $m['id'], '[page]' => $m['page'], '[date]' => date('d.m.Y H:i', (int) strtotime($m['createdate']))];
        $rows = $lines = '';
        $list = $m['data'];
        foreach ($m['files'] as $f) {
            $label = $f['field'];
            foreach ($form['fields'] as $field) {
                $label = $field['name'] === $f['field'] ? self::plain($field['label']) : $label;
            }
            $key = 'file:' . $f['field'];
            $list[$key] = ['name' => $f['field'], 'label' => $label, 'value' => (isset($list[$key]) ? $list[$key]['value'] . ', ' : '') . $f['name']];
        }
        // empty fields are replaced as well
        foreach ($form['fields'] as $field) {
            $text['[' . $field['name'] . ']'] = '';
        }
        foreach ($list as $d) {
            $text['[' . $d['name'] . ']'] = $d['value'];
            if ('' !== $d['value']) {
                $lines .= $d['label'] . ': ' . (str_contains($d['value'], "\n") ? "\n" : '') . $d['value'] . "\n";
                $rows .= self::mailRow($d['label'], $d['value']);
            }
        }
        $html = array_map(static fn ($v) => nl2br(rex_escape($v)), $text) + ['[all]' => self::mailTable($rows)];
        $text['[all]'] = rtrim($lines);
        $note = '' !== $note ? "\n\n" . $note : '';

        $mail->Subject = mb_substr((string) preg_replace('/\s+/', ' ', strtr($subject, $text)), 0, 200);
        $mail->isHTML(true);
        $t = form_builder_template::get($template);
        self::applyTemplate($mail, $t, strtr(nl2br(rex_escape($body . $note), false), $html), $html);
        $mail->AltBody = strtr($body . $note, $text);
    }

    /** The logo is part of the email, so it is visible even if the mail program blocks pictures from the internet. */
    public static function applyTemplate(rex_mailer $mail, ?array $t, ?string $content = null, array $values = []): void
    {
        $file = $t ? form_builder_template::logoFile($t) : '';
        $logo = '' !== $file && ('html' !== $t['layout'] || str_contains($t['html'], '[logo]')) && $mail->addEmbeddedImage($file, 'logo', basename($file)) ? 'cid:logo' : '';
        $mail->isHTML(true);
        $mail->Body = null === $content && $t ? form_builder_template::example($t, $logo) : form_builder_template::render($t, (string) $content, $values, $logo);
    }

    public static function mailRow(string $label, string $value): string
    {
        $cell = 'border-bottom:1px solid #e3e6ea;vertical-align:top;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d222b;';

        return '<tr><td style="' . $cell . 'padding:8px 16px 8px 0;font-weight:bold">' . rex_escape($label) . '</td><td style="' . $cell . 'padding:8px 0;word-break:break-word">' . nl2br(rex_escape($value), false) . '</td></tr>';
    }

    public static function mailTable(string $rows): string
    {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;width:100%">' . $rows . '</table>';
    }
}
