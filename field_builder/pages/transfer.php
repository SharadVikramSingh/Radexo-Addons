<?php

$csrf = rex_csrf_token::factory('field_builder');
$groups = field_builder::groups();

if ('post' === rex_request_method()) {
    $file = rex_files('file', 'array', []);
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ('export' === rex_post('func', 'string')) {
        $chosen = rex_post('groups', 'array', []);
        $list = array_filter($groups, static fn ($g) => in_array((string) $g['id'], $chosen, true));
        if ($list) {
            rex_response::cleanOutputBuffers();
            rex_response::setHeader('Content-Disposition', 'attachment; filename="field-groups-' . date('Y-m-d') . '.json"');
            rex_response::sendContent(field_builder::export(array_values($list)), 'application/json');
            exit;
        }
        echo rex_view::error(rex_i18n::msg('field_builder_choose'));
    } elseif (is_string($file['tmp_name'] ?? null) && is_uploaded_file($file['tmp_name'])) {
        $errors = [];
        $done = field_builder::import((string) rex_file::get($file['tmp_name']), $errors);
        echo $done ? rex_view::success(rex_i18n::msg('field_builder_imported', implode(', ', $done))) : '';
        echo $errors ? rex_view::error(implode('<br>', $errors)) : '';
    } else {
        echo rex_view::error(rex_i18n::msg('field_builder_choose_file'));
    }
}

$list = '';
foreach ($groups as $g) {
    $list .= '<label class="fb-check"><input type="checkbox" name="groups[]" value="' . $g['id'] . '" checked> ' . rex_escape($g['title']) . '</label>';
}
$start = static fn (string $func) => '<form method="post" enctype="multipart/form-data" action="' . rex_url::currentBackendPage() . '">' . $csrf->getHiddenField() . '<input type="hidden" name="func" value="' . $func . '"><p>' . rex_i18n::msg('field_builder_' . $func . '_text') . '</p>';
$boxes = [
    'export' => $list ? $start('export') . $list . '<br><button class="btn btn-save">' . rex_i18n::msg('field_builder_export') . '</button></form>' : '<p>' . rex_i18n::msg('field_builder_empty') . '</p>',
    'import' => $start('import') . '<p><input type="file" name="file" accept=".json,application/json" required aria-label="' . rex_i18n::msg('field_builder_import') . '"></p><button class="btn btn-save">' . rex_i18n::msg('field_builder_import') . '</button></form>',
];
foreach ($boxes as $key => $body) {
    $fragment = new rex_fragment();
    $fragment->setVar('title', rex_i18n::msg('field_builder_' . $key), false);
    $fragment->setVar('body', $body, false);
    echo $fragment->parse('core/page/section.php');
}
