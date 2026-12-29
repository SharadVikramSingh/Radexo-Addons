<?php

require_once __DIR__ . '/functions.php';

if (rex::isBackend() && rex::getUser()) {
    $addon = rex_addon::get('field_builder');
    rex_view::addCssFile($addon->getAssetsUrl('field_builder.css'));
    if ('field_builder' === rex_be_controller::getCurrentPagePart(1)) {
        rex_view::addJsFile($addon->getAssetsUrl('field_builder.js'));
    }

    // short texts for the popup of the AddOn "Section Picker"
    rex_extension::register('SECTION_PICKER_DEFAULTS', static function (rex_extension_point $ep) {
        $defaults = $ep->getSubject();
        foreach (rex_sql::factory()->getArray('SELECT name, title, description FROM ' . rex::getTable('field_builder')) as $g) {
            $defaults[field_builder::MODULE_PREFIX . $g['name']] ??= ['group' => 'content', 'title_de' => $g['title'], 'title_en' => $g['title'], 'text_de' => $g['description'], 'text_en' => $g['description']];
        }
        return $defaults;
    });
}
