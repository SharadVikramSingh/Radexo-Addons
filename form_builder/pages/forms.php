<?php

$csrf = rex_csrf_token::factory('form_builder');
$func = rex_request('func', 'string');
$id = rex_request('id', 'int');
$form = $id ? form_builder::form($id) : null;
$errors = [];
$edit = null;
$t = static fn (string $key): string => str_replace('\\n', "\n", rex_i18n::rawMsg('form_builder_' . $key));

/** Ready-made forms, in the language of the backend. */
$templates = static function (string $key) use ($t): array {
    $name = ['type' => 'text', 'label' => $t('tpl_name'), 'name' => 'name', 'required' => true, 'width' => 50];
    $email = ['type' => 'email', 'label' => $t('tpl_email'), 'name' => 'email', 'required' => true, 'width' => 50];
    $privacy = ['type' => 'accept', 'label' => $t('tpl_privacy'), 'name' => 'privacy', 'required' => true];
    // the first template of the AddOn, if it still exists
    $design = form_builder_template::get('classic') ? 'classic' : '';
    $base = ['id' => 0, 'name' => '', 'title' => '', 'fields' => [], 'settings' => [
        'template' => $design, 'confirm_template' => $design, 'subject' => '[form]', 'body' => "[all]\n\n[page]", 'to' => (string) rex::getErrorEmail(), 'confirm_subject' => $t('tpl_confirm_subject'), 'confirm_body' => $t('tpl_confirm_body'), 'success' => $t('tpl_success'), 'button' => $t('tpl_button'),
    ] + form_builder::SETTINGS];
    if ('contact' === $key) {
        $base['title'] = $t('tpl_contact');
        $base['settings']['subject'] = '[form]: [subject]';
        $base['fields'] = [$name, $email, ['type' => 'text', 'label' => $t('tpl_subject'), 'name' => 'subject', 'required' => true], ['type' => 'textarea', 'label' => $t('tpl_message'), 'name' => 'message', 'required' => true], $privacy];
    } elseif ('upload' === $key) {
        $base['title'] = $t('tpl_upload');
        $base['settings']['subject'] = '[form]: [name]';
        $base['fields'] = [$name, $email, ['type' => 'tel', 'label' => $t('tpl_phone'), 'name' => 'phone', 'required' => false], ['type' => 'textarea', 'label' => $t('tpl_message'), 'name' => 'message', 'required' => false],
            ['type' => 'file', 'label' => $t('tpl_files'), 'name' => 'files', 'required' => true, 'ext' => 'pdf, doc, docx, jpg, jpeg, png', 'mb' => 5, 'max' => 3], $privacy];
    }

    return $base;
};

if (in_array($func, ['save', 'delete'], true)) {
    if ('post' !== rex_request_method() || !$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
        $func = 'save' === $func && $form ? 'edit' : '';
    } elseif ('delete' === $func) {
        if ($form) {
            rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('form_builder') . ' WHERE id = ?', [$id]);
            echo rex_view::success(rex_i18n::msg('form_builder_deleted'));
        }
        $func = '';
    } else {
        $settings = rex_post('s', 'array', []);
        $settings['redirect'] = rex_post('redirect', 'string');
        $edit = ['id' => $form['id'] ?? 0, 'name' => $form['name'] ?? rex_post('name', 'string'), 'title' => rex_post('title', 'string'), 'fields' => json_decode(rex_post('fields', 'string'), true) ?: [],
            'settings' => array_map(static fn ($v) => is_string($v) ? $v : '', array_intersect_key($settings, form_builder::SETTINGS)) + form_builder::SETTINGS];
        if ($saved = form_builder::save($edit, $form, $errors)) {
            echo rex_view::success(rex_i18n::msg('form_builder_saved', $saved['title']));
            $edit = $saved;
        }
        $func = 'edit';
    }
}
if ('add' === $func) {
    $edit = $templates(rex_get('template', 'string'));
} elseif ('copy' === $func && $form) {
    $edit = ['id' => 0, 'name' => '', 'title' => $form['title'] . ' 2'] + $form;
} elseif ('edit' === $func) {
    $edit ??= $form;
}
if ($errors) {
    // the messages are escaped by rex_i18n
    echo rex_view::error('<ul><li>' . implode('</li><li>', array_unique($errors)) . '</li></ul>');
}

if ($edit) {
    $types = [];
    foreach (form_builder::TYPES as $type => $icon) {
        $types[$type] = ['icon' => $icon, 'label' => $t('type_' . $type), 'text' => $t('type_' . $type . '_text')];
    }
    $texts = [];
    foreach (['label', 'label_hint', 'name', 'help', 'placeholder', 'required', 'width', 'choices', 'choices_hint', 'ext', 'mb', 'max', 'add', 'remove', 'remove_confirm', 'up', 'down', 'copy', 'move', 'empty', 'new_field'] as $key) {
        $texts[$key] = $t('js_' . $key);
    }
    $data = ['types' => $types, 'texts' => $texts, 'fields' => $edit['fields'], 'choices' => form_builder::WITH_CHOICES, 'reserved' => form_builder_send::PLACEHOLDERS];
    $s = $edit['settings'];
    $line = static function (string $key, string $value, string $name, string $attr = '', bool $area = false) use ($t): string {
        $hint = rex_i18n::hasMsg('form_builder_' . $key . '_hint') ? '<small id="fb-' . $key . '-hint">' . $t($key . '_hint') . '</small>' : '';
        $attr .= '' !== $hint ? ' aria-describedby="fb-' . $key . '-hint"' : '';
        $control = $area ? '<textarea class="form-control" rows="6" id="fb-' . $key . '" name="' . $name . '" ' . $attr . '>' . "\n" . rex_escape($value) . '</textarea>' : '<input class="form-control" type="text" id="fb-' . $key . '" name="' . $name . '" value="' . rex_escape($value) . '" ' . $attr . '>';

        return '<div class="fb-line"><label for="fb-' . $key . '">' . rex_i18n::msg('form_builder_' . $key) . '</label>' . $control . $hint . '</div>';
    };
    $choose = static function (string $key) use ($s): string {
        $options = '<option value="">' . rex_i18n::msg('form_builder_no_template') . '</option>';
        foreach (form_builder_template::all() as $name => $tpl) {
            $options .= '<option value="' . rex_escape($name) . '"' . ($name === $s[$key] ? ' selected' : '') . '>' . rex_escape($tpl['title']) . '</option>';
        }

        return '<div class="fb-line"><label for="fb-' . $key . '">' . rex_i18n::msg('form_builder_template') . '</label><select class="form-control" id="fb-' . $key . '" name="s[' . $key . ']">' . $options . '</select><small><a href="' . rex_url::backendPage('form_builder/templates') . '" target="_blank">' . rex_i18n::msg('form_builder_edit_templates') . '</a></small></div>';
    };
    $set = static fn (string $key, string $attr = '', bool $area = false) => $line($key, $s[$key], 's[' . $key . ']', $attr, $area);
    ?>
    <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="fb-form" id="form-builder-editor" data-builder="<?= rex_escape(json_encode($data, JSON_THROW_ON_ERROR)) ?>">
        <?= $csrf->getHiddenField() ?>
        <input type="hidden" name="func" value="save"><input type="hidden" name="id" value="<?= $edit['id'] ?>"><input type="hidden" name="fields" value="">
        <div class="fb-box fb-cols">
            <?= $line('form_title', $edit['title'], 'title', 'maxlength="120" required') ?>
            <?= $line('name', $edit['name'], 'name', 'maxlength="60" pattern="[a-z0-9][a-z0-9_]*"' . ($edit['id'] ? ' readonly' : '')) ?>
        </div>
        <?php if ($edit['id']) { ?><p class="fb-use"><?= $t('use') ?> <code>[form <?= $edit['name'] ?>]</code></p><?php } ?>
        <h3 class="fb-title">1. <?= rex_i18n::msg('form_builder_fields') ?></h3>
        <div data-fb-root></div>
        <h3 class="fb-title">2. <?= rex_i18n::msg('form_builder_mail') ?></h3>
        <div class="fb-box">
            <p><?= rex_i18n::msg('form_builder_placeholders') ?> <span data-fb-tags></span></p>
            <div class="fb-cols"><?= $set('to', 'required') . $set('subject') ?></div>
            <?= $choose('template') . $set('body', '', true) ?>
        </div>
        <h3 class="fb-title">3. <?= rex_i18n::msg('form_builder_after') ?></h3>
        <div class="fb-box">
            <div class="fb-cols"><?= $set('button', 'maxlength="60"') ?><div class="fb-line"><span class="fb-label"><?= rex_i18n::msg('form_builder_redirect') ?></span><?= rex_var_link::getWidget(1, 'redirect', $s['redirect']) ?><small><?= rex_i18n::msg('form_builder_redirect_hint') ?></small></div></div>
            <?= $set('success', '', true) ?>
            <label class="fb-check"><input type="checkbox" name="s[confirm]" value="1" data-fb-toggle="fb-confirm-box" <?= '' !== $s['confirm'] ? 'checked' : '' ?>> <?= rex_i18n::msg('form_builder_confirm') ?></label>
            <div id="fb-confirm-box"><?= $choose('confirm_template') . $set('confirm_subject') . $set('confirm_body', '', true) ?></div>
        </div>
        <h3 class="fb-title">4. <?= rex_i18n::msg('form_builder_privacy') ?></h3>
        <div class="fb-box"><?= $set('keep', 'inputmode="numeric" pattern="[0-9]*" maxlength="4"') ?></div>
        <div class="fb-actions"><button class="btn btn-save" type="submit"><?= rex_i18n::msg('form_builder_save') ?></button> <a class="btn btn-default" href="<?= rex_url::currentBackendPage() ?>"><?= rex_i18n::msg('form_builder_back') ?></a></div>
    </form>
    <?php
    return;
}

$new = '';
foreach (['contact' => 'fa-envelope-o', 'upload' => 'fa-paperclip', 'blank' => 'fa-plus'] as $key => $icon) {
    $new .= '<a class="fb-start" href="' . rex_url::currentBackendPage(['func' => 'add', 'template' => $key]) . '"><i class="rex-icon ' . $icon . '"></i><b>' . rex_i18n::msg('form_builder_new_' . $key) . '</b><small>' . rex_i18n::msg('form_builder_new_' . $key . '_text') . '</small></a>';
}
$counts = array_column(rex_sql::factory()->getArray('SELECT form, COUNT(*) c FROM ' . rex::getTable('form_builder_message') . ' GROUP BY form'), 'c', 'form');
$rows = '';
foreach (form_builder::forms() as $f) {
    $url = static fn (string $func) => rex_url::currentBackendPage(['func' => $func, 'id' => $f['id']]);
    $rows .= '<tr><td><a href="' . $url('edit') . '"><b>' . rex_escape($f['title']) . '</b></a></td><td><code>[form ' . $f['name'] . ']</code></td><td>' . rex_escape($f['settings']['to']) . '</td>'
        . '<td><a href="' . rex_url::backendPage('form_builder/messages', ['form' => $f['name']]) . '">' . ($counts[$f['name']] ?? 0) . '</a></td><td class="fb-buttons"><a class="btn btn-xs btn-primary" href="' . $url('edit') . '">' . rex_i18n::msg('form_builder_edit') . '</a> <a class="btn btn-xs btn-default" href="' . $url('copy') . '">' . rex_i18n::msg('form_builder_copy') . '</a> '
        . '<form method="post" action="' . rex_url::currentBackendPage() . '" class="fb-inline">' . $csrf->getHiddenField() . '<input type="hidden" name="func" value="delete"><input type="hidden" name="id" value="' . $f['id'] . '"><button class="btn btn-xs btn-delete" data-confirm="' . rex_i18n::msg('form_builder_delete_confirm') . '">' . rex_i18n::msg('form_builder_delete') . '</button></form></td></tr>';
}
echo '<div class="fb-starts">' . $new . '</div>';
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('form_builder_forms'), false);
$fragment->setVar('content', $rows ? '<table class="table table-hover fb-table"><thead><tr><th>' . implode('</th><th>', array_map(static fn ($k) => rex_i18n::msg('form_builder_' . $k), ['form_title', 'shortcode', 'to', 'messages', 'actions'])) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>' : '<p class="fb-empty">' . rex_i18n::msg('form_builder_no_forms') . '</p>', false);
echo $fragment->parse('core/page/section.php');
