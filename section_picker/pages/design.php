<?php

$csrf = rex_csrf_token::factory('section_picker_design');

if (rex_request_method() === 'post' && (rex_post('save', 'bool') || rex_post('reset', 'bool'))) {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif (rex_post('reset', 'bool')) {
        rex_config::remove('section_picker', 'design');
        echo rex_view::success(rex_i18n::msg('section_picker_saved'));
    } else {
        $post = rex_post('design', 'array');
        $value = static fn (string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
        $design = [];
        foreach (section_picker::COLORS as $key => $default) {
            $design[$key] = section_picker::color($value($key), $default);
        }
        $design['columns'] = (string) max(2, min(6, (int) $value('columns')));
        $design['ratio'] = in_array($value('ratio'), ['16/10', '16/9', '4/3', '1/1'], true) ? $value('ratio') : '16/10';
        $design['fit'] = 'contain' === $value('fit') ? 'contain' : 'cover';
        $design['radius'] = (string) max(0, min(30, (int) $value('radius')));
        foreach (['image', 'text', 'number', 'search', 'groups'] as $key) {
            $design['show_' . $key] = '1' === $value('show_' . $key) ? '1' : '';
        }
        foreach ([...section_picker::TEXTS, ...array_map(static fn ($g) => 'group_' . $g, section_picker::GROUPS)] as $key) {
            $design[$key] = mb_substr($value($key), 0, 120);
        }
        rex_config::set('section_picker', 'design', $design);
        echo rex_view::success(rex_i18n::msg('section_picker_saved'));
    }
}

$d = section_picker::design();
$colors = '';
foreach (section_picker::COLORS as $key => $default) {
    $colors .= section_picker::row(rex_i18n::msg('section_picker_color_' . $key), section_picker::colorField("design[$key]", 'sp-' . $key, $d[$key], $d[$key], $default), '', 'sp-' . $key);
}
$choice = static fn (string $key, array $options): string => section_picker::row(rex_i18n::msg('section_picker_' . $key), section_picker::select("design[$key]", 'sp-' . $key, $options, $d[$key]), '', 'sp-' . $key);
$checks = '';
foreach (['image', 'text', 'number', 'search', 'groups'] as $key) {
    $checks .= '<label class="sp-check"><input type="checkbox" name="design[show_' . $key . ']" value="1"' . ($d['show_' . $key] ? ' checked' : '') . '> ' . rex_i18n::msg('section_picker_show_' . $key) . '</label>';
}
$layout = $choice('columns', ['2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'])
    . $choice('ratio', ['16/10' => '16:10', '16/9' => '16:9', '4/3' => '4:3', '1/1' => '1:1'])
    . $choice('fit', ['cover' => rex_i18n::rawMsg('section_picker_fit_cover'), 'contain' => rex_i18n::rawMsg('section_picker_fit_contain')])
    . section_picker::row(rex_i18n::msg('section_picker_radius'), '<input type="range" id="sp-radius" name="design[radius]" min="0" max="30" value="' . $d['radius'] . '">', '', 'sp-radius')
    . section_picker::row(rex_i18n::msg('section_picker_show'), $checks);
$input = static fn (string $key): string => section_picker::row(rex_i18n::msg('section_picker_text_' . $key), '<input class="form-control" type="text" id="sp-' . $key . '" name="design[' . $key . ']" maxlength="120" value="' . rex_escape($d[$key]) . '" placeholder="' . rex_i18n::msg('section_picker_default_' . $key) . '">', '', 'sp-' . $key);
$texts = implode('', array_map($input, section_picker::TEXTS))
    . section_picker::row(rex_i18n::msg('section_picker_group_names'), implode('', array_map(static fn ($g) => '<input class="form-control sp-group-name" type="text" aria-label="' . rex_i18n::msg('section_picker_default_group_' . $g) . '" name="design[group_' . $g . ']" maxlength="120" value="' . rex_escape($d['group_' . $g]) . '" placeholder="' . rex_i18n::msg('section_picker_default_group_' . $g) . '">', section_picker::GROUPS)), rex_i18n::msg('section_picker_empty_default'));

// small sample of the popup, changes while typing (section_picker.js)
$cards = '';
$samples = array_filter(section_picker::sections(), static fn ($s) => '' !== $s['image'] && !$s['hidden']);
foreach (array_slice($samples, 0, 6) as $s) {
    $cards .= '<div class="sp-card"><span class="sp-image"><img src="' . rex_escape($s['image']) . '" alt=""></span><span class="sp-copy"><span class="sp-name">' . ('' !== $s['number'] ? '<span class="sp-number">' . $s['number'] . '</span>' : '') . '<span>' . rex_escape($s['title']) . '</span></span><span class="sp-text">' . rex_escape($s['text']) . '</span></span></div>';
}
$classes = '';
foreach (['image', 'text', 'number', 'search', 'groups'] as $key) {
    $classes .= $d['show_' . $key] ? '' : ' sp-no-' . $key;
}
$nav = '<span class="sp-group is-active">' . rex_i18n::msg('section_picker_all') . '</span>';
foreach (['header', 'content', 'services'] as $group) {
    $nav .= '<span class="sp-group" data-sp-sample="group_' . $group . '">' . rex_escape(section_picker::text('group_' . $group)) . '</span>';
}
$sample = '<div class="sp-sample sp-box' . $classes . '" style="' . rex_escape(section_picker::style()) . '" aria-hidden="true"><div class="sp-head"><div class="sp-title"><b data-sp-sample="heading">' . rex_escape(section_picker::text('heading')) . '</b><span data-sp-sample="intro">' . rex_escape(section_picker::text('intro')) . '</span></div><span class="sp-search" data-sp-sample="search">' . rex_escape(section_picker::text('search')) . '</span></div><div class="sp-body"><div class="sp-groups">' . $nav . '</div><div class="sp-main"><div class="sp-grid">' . $cards . '</div></div></div></div>';

$buttons = '<button class="btn btn-save" type="submit" name="save" value="1">' . rex_i18n::msg('section_picker_save') . '</button> <button class="btn btn-delete" type="submit" name="reset" value="1" data-confirm="' . rex_i18n::msg('section_picker_reset_design') . '">' . rex_i18n::msg('section_picker_reset') . '</button>';
echo '<form class="sp-design" action="' . rex_url::currentBackendPage() . '" method="post">' . $csrf->getHiddenField()
    . '<div class="sp-fields">' . section_picker::panel(rex_i18n::msg('section_picker_colors'), $colors)
    . section_picker::panel(rex_i18n::msg('section_picker_layout'), $layout)
    . section_picker::panel(rex_i18n::msg('section_picker_texts'), $texts, $buttons) . '</div>'
    . '<div class="sp-side">' . section_picker::panel(rex_i18n::msg('section_picker_sample'), $sample) . '</div></form>';
