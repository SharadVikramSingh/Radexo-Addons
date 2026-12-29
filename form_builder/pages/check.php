<?php

$csrf = rex_csrf_token::factory('form_builder');
$mailer = rex_addon::get('phpmailer');
$to = rex_post('to', 'string');

if ('post' === rex_request_method()) {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        echo rex_view::error(rex_i18n::msg('form_builder_check_email'));
    } else {
        $error = '';
        try {
            $mail = new rex_mailer();
            $mail->Timeout = 20;
            $mail->addAddress($to);
            $mail->Subject = rex_i18n::rawMsg('form_builder_test_subject') . ' – ' . rex::getServerName();
            $mail->Body = rex_i18n::rawMsg('form_builder_test_body');
            if ($t = form_builder_template::get(rex_post('template', 'string'))) {
                form_builder_send::applyTemplate($mail, $t);
                $mail->AltBody = rex_i18n::rawMsg('form_builder_test_body');
            }
            $mail->addStringAttachment(rex_i18n::rawMsg('form_builder_test_body'), 'test.txt', 'base64', 'text/plain');
            $error = $mail->send() ? '' : ($mail->ErrorInfo ?: 'unknown error');
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        echo '' === $error ? rex_view::success(rex_i18n::msg('form_builder_test_ok', $to)) : rex_view::error(rex_i18n::msg('form_builder_test_failed') . '<br><code>' . nl2br(rex_escape($error)) . '</code>');
    }
}

$folder = form_builder_send::folder();
rex_dir::create($folder);
$method = (string) $mailer->getConfig('mailer');
$from = (string) $mailer->getConfig('from');
$file = form_builder::bytes((string) ini_get('upload_max_filesize'));
$post = form_builder::bytes((string) ini_get('post_max_size'));
$failed = (int) rex_sql::factory()->getArray('SELECT COUNT(*) c FROM ' . rex::getTable('form_builder_message') . " WHERE status = 'failed'")[0]['c'];
$mb = static fn (int $bytes): string => round($bytes / 1024 ** 2, 1) . ' MB';
// [label, value, ok|warn|bad, hint]
$checks = [
    ['method', strtoupper($method) . ('smtp' === $method ? ' · ' . $mailer->getConfig('host') . ':' . $mailer->getConfig('port') : ''), 'smtp' === $method || 'microsoft365' === $method ? 'ok' : 'warn', 'method_hint'],
    ['from', $from ?: '–', filter_var($from, FILTER_VALIDATE_EMAIL) ? 'ok' : 'bad', 'from_hint'],
    ['detour', rex_i18n::rawMsg($mailer->getConfig('detour_mode') ? 'form_builder_on' : 'form_builder_off'), $mailer->getConfig('detour_mode') ? 'warn' : 'ok', 'detour_hint'],
    ['uploads', rex_i18n::rawMsg(ini_get('file_uploads') ? 'form_builder_on' : 'form_builder_off'), ini_get('file_uploads') ? 'ok' : 'bad', 'uploads_hint'],
    ['upload_file', $mb($file), $file >= 5 * 1024 ** 2 ? 'ok' : 'warn', 'upload_file_hint'],
    ['upload_post', $post ? $mb($post) : '∞', !$post || $post > $file ? 'ok' : 'warn', 'upload_post_hint'],
    ['folder', 'redaxo/data/addons/form_builder/files', is_writable($folder) ? 'ok' : 'bad', 'folder_hint'],
    ['failed', (string) $failed, $failed ? 'warn' : 'ok', 'failed_check_hint'],
];
$rows = '';
foreach ($checks as [$key, $value, $status, $hint]) {
    $rows .= '<tr><td><span class="fb-dot is-' . $status . '"></span> <span class="sr-only">' . rex_i18n::msg('form_builder_' . $status) . '</span><b>' . rex_i18n::msg('form_builder_c_' . $key) . '</b></td><td>' . rex_escape($value) . '</td><td>' . ('ok' === $status ? rex_i18n::msg('form_builder_ok') : rex_i18n::msg('form_builder_' . $hint)) . '</td></tr>';
}
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('form_builder_check'), false);
$fragment->setVar('content', '<table class="table fb-table"><tbody>' . $rows . '</tbody></table>', false);
echo $fragment->parse('core/page/section.php');
$options = '<option value="">' . rex_i18n::msg('form_builder_no_template') . '</option>';
foreach (form_builder_template::all() as $name => $t) {
    $options .= '<option value="' . rex_escape($name) . '"' . ($name === rex_request('template', 'string') ? ' selected' : '') . '>' . rex_escape($t['title']) . '</option>';
}
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('form_builder_test'), false);
$fragment->setVar('body', '<form method="post" action="' . rex_url::currentBackendPage() . '">' . $csrf->getHiddenField() . '<p>' . rex_i18n::msg('form_builder_test_text') . '</p><div class="fb-top"><label class="sr-only" for="fb-to">' . rex_i18n::msg('form_builder_to') . '</label><input class="form-control" type="email" id="fb-to" name="to" required value="' . rex_escape($to) . '" placeholder="name@example.com"> <select class="form-control" name="template" aria-label="' . rex_i18n::msg('form_builder_template') . '">' . $options . '</select> <button class="btn btn-save">' . rex_i18n::msg('form_builder_test_send') . '</button></div><p><a href="' . rex_url::backendPage('phpmailer/config') . '">' . rex_i18n::msg('form_builder_test_settings') . '</a></p></form>', false);
echo $fragment->parse('core/page/section.php');
