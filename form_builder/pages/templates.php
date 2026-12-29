<?php

$csrf = rex_csrf_token::factory('form_builder');
$func = rex_request('func', 'string');
$name = rex_request('name', 'string');
$errors = [];
$edit = null;
// the preview is isolated from the backend, so the logo is put into it directly
$preview = static function (array $t): string {
    $logo = form_builder_template::logoFile($t);

    return form_builder_template::example($t, '' !== $logo ? 'data:' . rex_file::mimeType($logo) . ';base64,' . base64_encode((string) rex_file::get($logo)) : '');
};

if (in_array($func, ['save', 'delete', 'preview'], true)) {
    if ('post' !== rex_request_method() || !$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
        $func = form_builder_template::get($name) ? 'edit' : '';
    } elseif ('preview' === $func) {
        rex_response::cleanOutputBuffers();
        rex_response::sendJson(['html' => $preview(form_builder_template::clean(rex_post('t', 'array', []) + ['logo' => rex_post('logo', 'string')]))]);
        exit;
    } elseif ('delete' === $func) {
        form_builder_template::delete($name);
        echo rex_view::success(rex_i18n::msg('form_builder_template_deleted'));
        $func = '';
    } else {
        $edit = form_builder_template::clean(rex_post('t', 'array', []) + ['logo' => rex_post('logo', 'string')]);
        if (null !== $saved = form_builder_template::save($name, $edit, $errors)) {
            $name = $saved;
            echo rex_view::success(rex_i18n::msg('form_builder_saved', $edit['title']));
        } else {
            echo rex_view::error('<ul><li>' . implode('</li><li>', $errors) . '</li></ul>');
        }
        $func = 'edit';
    }
}
if ('add' === $func) {
    $name = '';
    $edit = ['footer' => rex::getServerName()] + form_builder_template::DEFAULTS;
} elseif ('copy' === $func && $t = form_builder_template::get($name)) {
    $name = '';
    $edit = ['title' => $t['title'] . ' 2'] + $t;
} elseif ('edit' === $func) {
    $edit ??= form_builder_template::get($name);
}

if ($edit) {
    // start for own HTML: the card design with placeholders instead of content
    $start = '' !== $edit['html'] ? $edit['html'] : form_builder_template::starter();
    $line = static function (string $key, string $control): string {
        $hint = rex_i18n::hasMsg('form_builder_t_' . $key . '_hint') ? '<small>' . rex_i18n::msg('form_builder_t_' . $key . '_hint') . '</small>' : '';

        return '<div class="fb-line" data-fb-line="' . $key . '"><label for="fbt-' . $key . '">' . rex_i18n::msg('form_builder_t_' . $key) . '</label>' . $control . $hint . '</div>';
    };
    $input = static fn (string $key, string $type = 'text', string $attr = '') => $line($key, '<input class="form-control" type="' . $type . '" id="fbt-' . $key . '" name="t[' . $key . ']" value="' . rex_escape($edit[$key]) . '" ' . $attr . '>');
    $layouts = '';
    foreach (form_builder_template::LAYOUTS as $l) {
        $layouts .= '<label class="fb-layout"><input type="radio" name="t[layout]" value="' . $l . '"' . ($l === $edit['layout'] ? ' checked' : '') . '><span class="fb-mini is-' . $l . '" aria-hidden="true"><i></i><i></i><i></i></span><b>' . rex_i18n::msg('form_builder_layout_' . $l) . '</b></label>';
    }
    ?>
    <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="fb-form fb-template" id="form-builder-template">
        <?= $csrf->getHiddenField() ?>
        <input type="hidden" name="func" value="save"><input type="hidden" name="name" value="<?= rex_escape($name) ?>">
        <div class="fb-box">
            <?= $input('title', 'text', 'maxlength="80" required') ?>
            <fieldset class="fb-line"><legend class="fb-label"><?= rex_i18n::msg('form_builder_t_layout') ?></legend><div class="fb-layouts"><?= $layouts ?></div></fieldset>
            <div class="fb-line"><span class="fb-label"><?= rex_i18n::msg('form_builder_t_logo') ?></span><?= rex_var_media::getWidget(1, 'logo', $edit['logo'], ['types' => implode(',', form_builder_template::IMAGES)]) ?><small><?= rex_i18n::msg('form_builder_t_logo_hint') ?></small></div>
            <div class="fb-cols"><?= $input('logo_width', 'number', 'min="40" max="500"') . $input('accent', 'color') . $input('background', 'color') ?></div>
            <?= $input('header', 'text', 'maxlength="200"') ?>
            <?= $line('footer', '<textarea class="form-control" rows="4" id="fbt-footer" name="t[footer]">' . "\n" . rex_escape($edit['footer']) . '</textarea>') ?>
            <?= $line('html', '<textarea class="form-control fb-html" rows="18" spellcheck="false" id="fbt-html" name="t[html]">' . "\n" . rex_escape($start) . '</textarea>') ?>
        </div>
        <div class="fb-preview">
            <h3 class="fb-title"><?= rex_i18n::msg('form_builder_preview') ?></h3>
            <iframe title="<?= rex_i18n::msg('form_builder_preview') ?>" sandbox srcdoc="<?= rex_escape($preview(['html' => $start] + $edit)) ?>"></iframe>
        </div>
        <div class="fb-actions"><button class="btn btn-save" type="submit"><?= rex_i18n::msg('form_builder_save') ?></button> <a class="btn btn-default" href="<?= rex_url::currentBackendPage() ?>"><?= rex_i18n::msg('form_builder_back') ?></a>
            <?php if ('' !== $name) { ?><a class="btn btn-default" href="<?= rex_url::backendPage('form_builder/check', ['template' => $name]) ?>"><?= rex_i18n::msg('form_builder_test') ?></a><?php } ?></div>
    </form>
    <?php
    return;
}

$used = [];
foreach (form_builder::forms() as $f) {
    foreach (array_unique([$f['settings']['template'], $f['settings']['confirm_template']]) as $n) {
        $used[$n][] = $f['title'];
    }
}
$cards = '';
foreach (form_builder_template::all() as $n => $t) {
    $url = static fn (string $func) => rex_url::currentBackendPage(['func' => $func, 'name' => $n]);
    $cards .= '<div class="fb-design"><a class="fb-thumb" href="' . $url('edit') . '" tabindex="-1" aria-hidden="true"><iframe title="" sandbox tabindex="-1" loading="lazy" srcdoc="' . rex_escape($preview($t)) . '"></iframe></a><div class="fb-design-text"><b>' . rex_escape($t['title']) . '</b><small>' . (isset($used[$n]) ? rex_i18n::msg('form_builder_used_by', implode(', ', $used[$n])) : rex_i18n::msg('form_builder_unused')) . '</small>'
        . '<div><a class="btn btn-xs btn-primary" href="' . $url('edit') . '">' . rex_i18n::msg('form_builder_edit') . '</a> <a class="btn btn-xs btn-default" href="' . $url('copy') . '">' . rex_i18n::msg('form_builder_copy') . '</a> '
        . (isset($used[$n]) ? '' : '<form method="post" action="' . rex_url::currentBackendPage() . '" class="fb-inline">' . $csrf->getHiddenField() . '<input type="hidden" name="func" value="delete"><input type="hidden" name="name" value="' . rex_escape($n) . '"><button class="btn btn-xs btn-delete" data-confirm="' . rex_i18n::msg('form_builder_template_delete_confirm') . '">' . rex_i18n::msg('form_builder_delete') . '</button></form>') . '</div></div></div>';
}
echo '<p>' . rex_i18n::msg('form_builder_templates_text') . '</p><p><a class="btn btn-save" href="' . rex_url::currentBackendPage(['func' => 'add']) . '"><i class="rex-icon fa-plus"></i> ' . rex_i18n::msg('form_builder_new_template') . '</a></p><div class="fb-designs">' . $cards . '</div>';
