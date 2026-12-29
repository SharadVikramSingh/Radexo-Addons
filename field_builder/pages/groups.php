<?php

$addon = rex_addon::get('field_builder');
$csrf = rex_csrf_token::factory('field_builder');
$func = rex_request('func', 'string');
$id = rex_request('id', 'int');
$group = $id ? field_builder::group($id) : null;
$errors = [];
$form = null;

if (in_array($func, ['save', 'delete', 'example'], true)) {
    if ('post' !== rex_request_method() || !$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
        $func = 'save' === $func ? 'edit' : '';
        $form = 'edit' === $func ? $group : null;
    } elseif ('delete' === $func) {
        echo $group && field_builder::delete($group) ? rex_view::success(rex_i18n::msg('field_builder_deleted')) : rex_view::error(rex_i18n::msg('field_builder_delete_used'));
        $func = '';
    } elseif ('example' === $func) {
        $done = field_builder::group('team_example') ? [] : field_builder::import((string) rex_file::get($addon->getPath('examples/team.json')), $errors);
        echo $done ? rex_view::success(rex_i18n::msg('field_builder_example_done')) : rex_view::error($errors ? implode('<br>', $errors) : rex_i18n::msg('field_builder_example_exists'));
        $errors = [];
        $func = '';
    } else {
        $form = [
            'id' => $group['id'] ?? 0, 'name' => $group['name'] ?? rex_post('name', 'string'), 'title' => rex_post('title', 'string'), 'description' => rex_post('description', 'string'),
            'fields' => json_decode(rex_post('fields', 'string'), true) ?: [], 'template' => rex_post('template', 'string'), 'auto' => rex_post('auto', 'bool'), 'module_id' => $group['module_id'] ?? 0,
        ];
        if ($saved = field_builder::save($form, $group, $errors)) {
            echo rex_view::success(rex_i18n::msg($group ? 'field_builder_saved' : 'field_builder_created', $saved['title']));
            $form = $group = $saved;
            if (!$saved['auto'] && $missing = field_builder::unprinted($saved['fields'], $saved['template'])) {
                echo rex_view::warning(rex_i18n::msg('field_builder_unprinted') . '<br><code>' . implode('</code><br><code>', array_map(rex_escape(...), $missing)) . '</code>');
            }
        }
        $func = 'edit';
    }
}

if ('add' === $func || 'copy' === $func) {
    $form = ['id' => 0, 'name' => '', 'title' => '', 'description' => '', 'fields' => [], 'template' => '', 'auto' => true, 'module_id' => 0];
    if ('copy' === $func && $group) {
        $form = ['id' => 0, 'module_id' => 0, 'name' => '', 'title' => $group['title'] . ' 2'] + $group;
    }
} elseif ('edit' === $func) {
    $form ??= $group;
}

if ($errors) {
    // the messages are escaped by rex_i18n
    echo rex_view::error('<ul><li>' . implode('</li><li>', $errors) . '</li></ul>');
}

if ($form) {
    $types = [];
    foreach (field_builder::TYPES as $type => $icon) {
        $types[$type] = ['icon' => $icon, 'label' => rex_i18n::rawMsg('field_builder_type_' . $type), 'text' => rex_i18n::rawMsg('field_builder_type_' . $type . '_text')];
    }
    $texts = [];
    foreach (['label', 'name', 'name_hint', 'help', 'default', 'required', 'width', 'choices', 'choices_hint', 'button', 'min', 'max', 'add', 'add_sub', 'remove', 'remove_confirm', 'up', 'down', 'copy', 'move', 'empty', 'empty_sub', 'new_field'] as $key) {
        $texts[$key] = rex_i18n::rawMsg('field_builder_js_' . $key);
    }
    $data = [
        'types' => $types, 'texts' => $texts, 'fields' => $form['fields'], 'required' => field_builder::CAN_BE_REQUIRED, 'fullWidth' => field_builder::FULL_WIDTH,
        'start' => $addon->getConfig('wrapper_start'), 'end' => $addon->getConfig('wrapper_end'),
    ];
    $input = static fn (string $key, string $attr = '') => '<div class="fb-line"><label for="fb-' . $key . '">' . rex_i18n::msg('field_builder_' . ('title' === $key ? 'name_title' : $key)) . '</label><input class="form-control" type="text" id="fb-' . $key . '" name="' . $key . '" value="' . rex_escape($form[$key]) . '" ' . $attr . '><small>' . rex_i18n::msg('field_builder_' . $key . '_hint') . '</small></div>';
    $usage = $form['module_id'] ? field_builder::usage($form) : 0;
    if (!empty($group['unreadable']) && $form['id']) {
        echo rex_view::warning(rex_i18n::msg('field_builder_unreadable'));
    }
    ?>
    <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="fb-form" id="fb-form" data-builder="<?= rex_escape(json_encode($data, JSON_THROW_ON_ERROR)) ?>">
        <?= $csrf->getHiddenField() ?>
        <input type="hidden" name="func" value="save"><input type="hidden" name="id" value="<?= $form['id'] ?>"><input type="hidden" name="fields" value="">
        <div class="fb-box fb-head">
            <?= $input('title', 'maxlength="120" required') ?>
            <?= $input('name', 'maxlength="60" pattern="[a-z][a-z0-9_]*"' . ($form['id'] ? ' readonly' : '')) ?>
            <?= $input('description', 'maxlength="255"') ?>
        </div>
        <?php if ($usage) { ?><p class="alert alert-info"><?= rex_i18n::msg('field_builder_used_hint', (string) $usage) ?></p><?php } ?>
        <h3 class="fb-title"><?= rex_i18n::msg('field_builder_fields') ?></h3>
        <div class="fb-fields" data-fb-root></div>
        <h3 class="fb-title"><?= rex_i18n::msg('field_builder_output') ?></h3>
        <div class="fb-box">
            <label class="fb-check"><input type="checkbox" name="auto" value="1" <?= $form['auto'] ? 'checked' : '' ?>> <?= rex_i18n::msg('field_builder_auto') ?></label>
            <small><?= rex_i18n::rawMsg('field_builder_auto_hint') ?><?php if ($form['module_id']) { ?> <a href="<?= rex_url::backendPage('modules/modules', ['function' => 'edit', 'module_id' => $form['module_id']]) ?>"><?= rex_i18n::msg('field_builder_open_module') ?></a><?php } ?></small>
            <textarea class="form-control fb-code" name="template" rows="16" spellcheck="false" aria-label="<?= rex_i18n::msg('field_builder_output') ?>"><?= "\n" . rex_escape($form['template']) ?></textarea>
        </div>
        <div class="fb-actions">
            <button class="btn btn-save" type="submit"><?= rex_i18n::msg('field_builder_save') ?></button>
            <a class="btn btn-default" href="<?= rex_url::currentBackendPage() ?>"><?= rex_i18n::msg('field_builder_back') ?></a>
        </div>
    </form>
    <?php
    return;
}

$button = static fn (string $func, int $id, string $label, string $class, string $confirm = '') => '<form method="post" action="' . rex_url::currentBackendPage() . '" class="fb-inline">' . $csrf->getHiddenField() . '<input type="hidden" name="func" value="' . $func . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-xs ' . $class . '"' . ('' !== $confirm ? ' data-confirm="' . $confirm . '"' : '') . '>' . $label . '</button></form>';
$groups = field_builder::groups();
$rows = '';
foreach ($groups as $g) {
    $usage = field_builder::usage($g);
    $url = static fn (string $func) => rex_url::currentBackendPage(['func' => $func, 'id' => $g['id']]);
    $rows .= '<tr><td><a href="' . $url('edit') . '"><b>' . rex_escape($g['title']) . '</b></a><br><small>' . rex_escape($g['description']) . '</small></td>'
        . '<td><code>' . rex_escape($g['name']) . '</code></td><td>' . count(array_filter($g['fields'], static fn ($f) => 'heading' !== $f['type'])) . '</td>'
        . '<td>' . ($usage ?: '–') . '</td><td class="fb-buttons"><a class="btn btn-xs btn-primary" href="' . $url('edit') . '">' . rex_i18n::msg('field_builder_edit') . '</a> <a class="btn btn-xs btn-default" href="' . $url('copy') . '">' . rex_i18n::msg('field_builder_copy') . '</a> '
        . ($usage ? '' : $button('delete', $g['id'], rex_i18n::msg('field_builder_delete'), 'btn-delete', rex_i18n::msg('field_builder_delete_confirm'))) . '</td></tr>';
}
$content = $groups
    ? '<table class="table table-hover fb-table"><thead><tr><th>' . implode('</th><th>', array_map(static fn ($k) => rex_i18n::msg('field_builder_' . $k), ['name_title', 'name', 'fields', 'used', 'actions'])) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>'
    : '<div class="fb-empty"><p>' . rex_i18n::msg('field_builder_empty') . '</p></div>';
echo '<p class="fb-top"><a class="btn btn-save" href="' . rex_url::currentBackendPage(['func' => 'add']) . '"><i class="rex-icon fa-plus"></i> ' . rex_i18n::msg('field_builder_add') . '</a> '
    . (field_builder::group('team_example') ? '' : str_replace('btn-xs ', '', $button('example', 0, rex_i18n::msg('field_builder_example'), 'btn-default'))) . '</p>';
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('field_builder_groups'), false);
$fragment->setVar('content', $content, false);
echo $fragment->parse('core/page/section.php');
