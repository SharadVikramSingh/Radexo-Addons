<?php

$csrf = rex_csrf_token::factory('form_builder');
$func = rex_request('func', 'string');
$id = rex_request('id', 'int');
$filter = rex_request('form', 'string');
$table = rex::getTable('form_builder_message');
$forms = array_column(form_builder::forms(), 'title', 'name');
$message = $id ? form_builder_send::message($id) : null;
form_builder_send::cleanUp();

if ('file' === $func && $message && $file = $message['files'][rex_get('n', 'int')] ?? null) {
    $path = form_builder_send::folder() . $file['file'];
    if (is_file($path)) {
        rex_response::cleanOutputBuffers();
        rex_response::setHeader('X-Content-Type-Options', 'nosniff');
        rex_response::sendFile($path, 'application/octet-stream', 'attachment', $file['name']);
        exit;
    }
    echo rex_view::error(rex_i18n::msg('form_builder_file_missing'));
}

if (in_array($func, ['delete', 'resend', 'csv'], true)) {
    if ('post' !== rex_request_method() || !$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ('delete' === $func && $message) {
        form_builder_send::delete($id);
        $message = null;
        echo rex_view::success(rex_i18n::msg('form_builder_message_deleted'));
    } elseif ('resend' === $func && $message) {
        echo form_builder_send::deliver($id) ? rex_view::success(rex_i18n::msg('form_builder_resent')) : rex_view::error(rex_i18n::msg('form_builder_resend_failed'));
        $message = form_builder_send::message($id);
    } elseif ('csv' === $func && isset($forms[$filter])) {
        $rows = rex_sql::factory()->getArray("SELECT * FROM $table WHERE form = ? AND status != 'spam' ORDER BY id", [$filter]);
        $columns = [];
        foreach ($rows as &$r) {
            $r['data'] = json_decode((string) $r['data'], true) ?: [];
            $r['files'] = json_decode((string) $r['files'], true) ?: [];
            $columns += array_column($r['data'], 'label', 'name');
        }
        unset($r);
        // a leading = + - @ would run as a formula in Excel
        $cell = static fn (string $v): string => preg_match('/^[=+\-@\t]/', $v) && !preg_match('/^[+\-]?[0-9 ()\/.]+$/', $v) ? "'" . $v : $v;
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_map($cell, ['ID', rex_i18n::rawMsg('form_builder_date'), ...array_values($columns), rex_i18n::rawMsg('form_builder_files')]), ';', '"', '');
        foreach ($rows as $r) {
            $values = array_column($r['data'], 'value', 'name');
            fputcsv($out, array_map($cell, [(string) $r['id'], $r['createdate'], ...array_map(static fn ($n) => (string) ($values[$n] ?? ''), array_keys($columns)), implode(', ', array_column($r['files'], 'name'))]), ';', '"', '');
        }
        rewind($out);
        rex_response::cleanOutputBuffers();
        rex_response::setHeader('Content-Disposition', 'attachment; filename="' . $filter . '-' . date('Y-m-d') . '.csv"');
        rex_response::sendContent("\xEF\xBB\xBF" . stream_get_contents($out), 'text/csv');
        exit;
    }
}

$button = static fn (string $func, int $id, string $label, string $class, string $confirm = '') => '<form method="post" action="' . rex_url::currentBackendPage(['form' => $filter]) . '" class="fb-inline">' . $csrf->getHiddenField() . '<input type="hidden" name="func" value="' . $func . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn ' . $class . '"' . ('' !== $confirm ? ' data-confirm="' . $confirm . '"' : '') . '>' . $label . '</button></form>';
$badge = static fn (array $m) => '<span class="fb-badge is-' . rex_escape($m['status']) . '">' . rex_i18n::msg('form_builder_status_' . $m['status']) . '</span>';
$date = static fn (array $m) => rex_formatter::intlDateTime($m['createdate'], [IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT]);

if ($message && in_array($func, ['view', 'resend'], true)) {
    if (!$message['seen']) {
        rex_sql::factory()->setQuery("UPDATE $table SET seen = 1 WHERE id = ?", [$id]);
    }
    $rows = '';
    foreach ($message['data'] as $d) {
        $value = nl2br(rex_escape($d['value']));
        $value = 'email' === $d['type'] && '' !== $value ? '<a href="mailto:' . $value . '">' . $value . '</a>' : $value;
        $rows .= '<tr><th>' . rex_escape($d['label']) . '</th><td>' . ($value ?: '–') . '</td></tr>';
    }
    foreach ($message['files'] as $n => $f) {
        $rows .= '<tr><th>' . rex_i18n::msg('form_builder_file') . '</th><td><a href="' . rex_url::currentBackendPage(['func' => 'file', 'id' => $id, 'n' => $n]) . '"><i class="rex-icon fa-paperclip"></i> ' . rex_escape($f['name']) . '</a> (' . rex_formatter::bytes($f['size'], [1]) . ')</td></tr>';
    }
    $rows .= '<tr><th>' . rex_i18n::msg('form_builder_page') . '</th><td>' . rex_escape($message['page']) . '</td></tr>'
        . '<tr><th>' . rex_i18n::msg('form_builder_status') . '</th><td>' . $badge($message) . ('' !== (string) $message['error'] ? '<p class="fb-mailerror">' . nl2br(rex_escape($message['error'])) . '</p><small>' . rex_i18n::msg('form_builder_failed_hint') . '</small>' : '') . '</td></tr>';
    $fragment = new rex_fragment();
    $fragment->setVar('title', rex_escape($forms[$message['form']] ?? $message['form']) . ' · ' . $date($message), false);
    $fragment->setVar('content', '<table class="table fb-detail"><tbody>' . $rows . '</tbody></table>', false);
    echo $fragment->parse('core/page/section.php');
    echo '<p><a class="btn btn-default" href="' . rex_url::currentBackendPage(['form' => $filter]) . '">' . rex_i18n::msg('form_builder_back') . '</a> '
        . (isset($forms[$message['form']]) ? $button('resend', $id, rex_i18n::msg('form_builder_resend'), 'btn-primary') . ' ' : '')
        . $button('delete', $id, rex_i18n::msg('form_builder_delete'), 'btn-delete', rex_i18n::msg('form_builder_message_delete_confirm')) . '</p>';
    return;
}

$where = isset($forms[$filter]) ? ' WHERE form = ?' : '';
$params = isset($forms[$filter]) ? [$filter] : [];
$total = (int) rex_sql::factory()->getArray("SELECT COUNT(*) c FROM $table$where", $params)[0]['c'];
$pager = new rex_pager(30);
$pager->setRowCount($total);
$list = rex_sql::factory()->getArray("SELECT * FROM $table$where ORDER BY id DESC LIMIT " . $pager->getCursor() . ', 30', $params);
$options = '<option value="">' . rex_i18n::msg('form_builder_all_forms') . '</option>';
foreach ($forms as $name => $title) {
    $options .= '<option value="' . $name . '"' . ($name === $filter ? ' selected' : '') . '>' . rex_escape($title) . '</option>';
}
echo '<div class="fb-top"><form method="get" class="fb-inline"><input type="hidden" name="page" value="form_builder/messages"><label for="fb-filter" class="sr-only">' . rex_i18n::msg('form_builder_forms') . '</label><select class="form-control" id="fb-filter" name="form">' . $options . '</select> <button class="btn btn-default">' . rex_i18n::msg('form_builder_show') . '</button></form> '
    . ($where && $total ? $button('csv', 0, '<i class="rex-icon fa-download"></i> CSV', 'btn-default') : '') . '</div>';
$rows = '';
foreach ($list as $r) {
    $data = json_decode((string) $r['data'], true) ?: [];
    $short = implode(' · ', array_slice(array_filter(array_column(array_filter($data, static fn ($d) => 'accept' !== $d['type']), 'value')), 0, 3));
    $url = rex_url::currentBackendPage(['func' => 'view', 'id' => $r['id'], 'form' => $filter]);
    $rows .= '<tr' . ($r['seen'] ? '' : ' class="is-new"') . '><td>' . $date($r) . '</td><td>' . rex_escape($forms[$r['form']] ?? $r['form']) . '</td><td><a href="' . $url . '">' . rex_escape(mb_strimwidth($short ?: '#' . $r['id'], 0, 120, '…')) . '</a>' . ('[]' !== $r['files'] ? ' <i class="rex-icon fa-paperclip" title="' . rex_i18n::msg('form_builder_files') . '"></i>' : '') . '</td><td>' . $badge($r) . '</td>'
        . '<td class="fb-buttons"><a class="btn btn-xs btn-primary" href="' . $url . '">' . rex_i18n::msg('form_builder_open') . '</a> ' . $button('delete', (int) $r['id'], rex_i18n::msg('form_builder_delete'), 'btn-xs btn-delete', rex_i18n::msg('form_builder_message_delete_confirm')) . '</td></tr>';
}
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('form_builder_messages') . ' (' . $total . ')', false);
$fragment->setVar('content', $rows ? '<table class="table table-hover fb-table"><thead><tr><th>' . implode('</th><th>', array_map(static fn ($k) => rex_i18n::msg('form_builder_' . $k), ['date', 'form', 'message', 'status', 'actions'])) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>' : '<p class="fb-empty">' . rex_i18n::msg('form_builder_no_messages') . '</p>', false);
echo $fragment->parse('core/page/section.php');
if ($total > 30) {
    $fragment = new rex_fragment();
    $fragment->setVar('urlprovider', new rex_context(['page' => 'form_builder/messages', 'form' => $filter]));
    $fragment->setVar('pager', $pager);
    echo $fragment->parse('core/navigations/pagination.php');
}
