<?php

$addon = rex_addon::get('image_view');
$csrf = rex_csrf_token::factory('image_view');
$modes = ['normal', 'small', 'hide'];
$areas = ['content', 'mediapool', 'other'];

if (rex_request_method() === 'post') {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $mode = rex_post('mode', 'string');
        $addon->setConfig('mode', in_array($mode, $modes, true) ? $mode : 'small');
        $addon->setConfig('size', max(40, min(400, rex_post('size', 'int', 120))));
        foreach ($areas as $area) {
            $addon->setConfig($area, rex_post($area, 'bool'));
        }
        echo rex_view::success(rex_i18n::msg('image_view_saved'));
    }
}

$size = (int) $addon->getConfig('size');
$body = '<fieldset><legend>' . rex_i18n::msg('image_view_start') . '</legend>';
foreach ($modes as $mode) {
    $body .= '<div class="radio"><label><input type="radio" name="mode" value="' . $mode . '"' . ($mode === $addon->getConfig('mode') ? ' checked' : '') . '> <b>' . rex_i18n::msg('image_view_' . $mode) . '</b> – ' . rex_i18n::msg('image_view_' . $mode . '_help') . '</label></div>';
}
$body .= '<p class="help-block">' . rex_i18n::msg('image_view_start_help') . '</p></fieldset>'
    . '<fieldset><legend>' . rex_i18n::msg('image_view_size') . '</legend><div class="form-group"><label for="image-view-size">' . rex_i18n::msg('image_view_size_label') . '</label>'
    . '<div class="input-group" style="max-width:180px"><input class="form-control" type="number" id="image-view-size" name="size" min="40" max="400" step="10" value="' . $size . '"><span class="input-group-addon">px</span></div>'
    . '<p class="help-block">' . rex_i18n::msg('image_view_size_help') . '</p></div></fieldset>'
    . '<fieldset><legend>' . rex_i18n::msg('image_view_areas') . '</legend>';
foreach ($areas as $area) {
    $body .= '<div class="checkbox"><label><input type="checkbox" name="' . $area . '" value="1"' . ($addon->getConfig($area) ? ' checked' : '') . '> ' . rex_i18n::msg('image_view_' . $area) . '</label></div>';
}
$body .= '</fieldset>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', rex_i18n::msg('image_view_settings'));
$fragment->setVar('body', $body, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit">' . rex_i18n::msg('image_view_save') . '</button>', false);
echo '<form action="' . rex_url::currentBackendPage() . '" method="post">' . $csrf->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
