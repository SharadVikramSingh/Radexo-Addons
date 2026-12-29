<?php

$csrf = rex_csrf_token::factory('section_picker_sections');
$sections = section_picker::sections();
$key = rex_request('section', 'string');
$groups = [];
foreach (section_picker::GROUPS as $group) {
    $groups[$group] = section_picker::text('group_' . $group);
}

if (isset($sections[$key]) && rex_request_method() === 'post' && (rex_post('save', 'bool') || rex_post('reset', 'bool'))) {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $all = (array) rex_config::get('section_picker', 'sections', []);
        unset($all[$key]);
        if (!rex_post('reset', 'bool')) {
            $own = array_map(trim(...), rex_post('section_data', [['title', 'string'], ['text', 'string'], ['group', 'string'], ['image', 'string'], ['color', 'string'], ['hidden', 'string']]));
            $own['color'] = section_picker::color($own['color']);
            $own['group'] = isset($groups[$own['group']]) && $own['group'] !== $sections[$key]['default']['group'] ? $own['group'] : '';
            $own['image'] = rex_media::get($own['image']) ? $own['image'] : '';
            if ($own = array_filter($own, static fn ($v) => '' !== $v)) {
                $all[$key] = $own;
            }
        }
        rex_config::set('section_picker', 'sections', $all);
        echo rex_view::success(rex_i18n::msg('section_picker_saved'));
        $sections = section_picker::sections();
        if (!rex_post('stay', 'bool')) {
            $key = '';
        }
    }
}

if (isset($sections[$key])) {
    $s = $sections[$key];
    $own = $s['own'] + ['title' => '', 'text' => '', 'group' => '', 'image' => '', 'color' => '', 'hidden' => ''];
    $body = '<div class="sp-edit"><div>'
        . section_picker::row(rex_i18n::msg('section_picker_field_title'), '<input class="form-control" type="text" id="sp-title" name="section_data[title]" maxlength="80" value="' . rex_escape($own['title']) . '" placeholder="' . rex_escape($s['default']['title']) . '">', '', 'sp-title')
        . section_picker::row(rex_i18n::msg('section_picker_field_text'), '<textarea class="form-control" id="sp-text" name="section_data[text]" rows="3" maxlength="240" placeholder="' . rex_escape($s['default']['text']) . '">' . rex_escape($own['text']) . '</textarea>', rex_i18n::msg('section_picker_empty_default'), 'sp-text')
        . section_picker::row(rex_i18n::msg('section_picker_field_image'), rex_var_media::getWidget('9001', 'section_data[image]', $own['image'], ['types' => 'jpg,jpeg,png,webp,gif,svg']), rex_i18n::msg('section_picker_image_help'))
        . section_picker::row(rex_i18n::msg('section_picker_field_group'), section_picker::select('section_data[group]', 'sp-group', $groups, $s['group']), '', 'sp-group')
        . section_picker::row(rex_i18n::msg('section_picker_field_color'), section_picker::colorField('section_data[color]', 'sp-color', $own['color'], $own['color'] ?: section_picker::design()['accent'], rex_i18n::msg('section_picker_like_design')), rex_i18n::msg('section_picker_color_help'), 'sp-color')
        . section_picker::row(rex_i18n::msg('section_picker_field_hidden'), '<label class="sp-check"><input type="checkbox" name="section_data[hidden]" value="1"' . ($s['hidden'] ? ' checked' : '') . '> ' . rex_i18n::msg('section_picker_hide') . '</label>')
        . '</div><div class="sp-edit-image">' . ('' !== $s['image'] ? '<img src="' . rex_escape($s['image']) . '" alt="">' : '') . '<p class="help-block">' . rex_i18n::msg('section_picker_current_image') . '</p></div></div>';
    $buttons = '<button class="btn btn-save" type="submit" name="save" value="1">' . rex_i18n::msg('section_picker_save') . '</button> '
        . '<a class="btn btn-default" href="' . rex_url::currentBackendPage() . '">' . rex_i18n::msg('section_picker_back') . '</a> '
        . '<button class="btn btn-delete" type="submit" name="reset" value="1" data-confirm="' . rex_i18n::msg('section_picker_reset_one') . '">' . rex_i18n::msg('section_picker_reset') . '</button>';
    echo '<form action="' . rex_url::currentBackendPage(['section' => $key]) . '" method="post">' . $csrf->getHiddenField()
        . section_picker::panel(rex_i18n::msg('section_picker_edit', $s['number'] ? $s['number'] . ' · ' . $s['name'] : $s['name']), $body, $buttons) . '</form>';

    return;
}

$rows = '';
foreach ($sections as $name => $s) {
    $url = rex_url::currentBackendPage(['section' => $name]);
    $rows .= '<tr' . ($s['hidden'] ? ' class="sp-is-hidden"' : '') . '><td class="sp-thumb"><a href="' . $url . '" tabindex="-1" aria-hidden="true">' . ('' !== $s['image'] ? '<img src="' . rex_escape($s['image']) . '" alt="" loading="lazy">' : '') . '</a></td>'
        . '<td><a href="' . $url . '"><b>' . rex_escape($s['title']) . '</b></a><br><small>' . rex_escape(trim($s['number'] . ' · ' . $s['name'], ' ·')) . '</small></td>'
        . '<td>' . rex_escape($s['text']) . '</td><td>' . rex_escape($groups[$s['group']]) . '</td>'
        . '<td>' . ($s['hidden'] ? rex_i18n::msg('section_picker_status_hidden') : ($s['own'] ? rex_i18n::msg('section_picker_status_own') : rex_i18n::msg('section_picker_status_default'))) . '</td>'
        . '<td class="rex-table-action"><a href="' . $url . '"><i class="rex-icon rex-icon-edit"></i> ' . rex_i18n::msg('section_picker_change') . '</a></td></tr>';
}
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('section_picker_sections'));
$fragment->setVar('content', '<table class="table table-hover sp-table"><thead><tr><th>' . implode('</th><th>', array_map(static fn ($k) => rex_i18n::msg('section_picker_' . $k), ['field_image', 'field_title', 'field_text', 'field_group', 'status'])) . '</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table>', false);
echo $fragment->parse('core/page/section.php');
