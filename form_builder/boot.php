<?php

if (rex::isBackend()) {
    if (rex::getUser()) {
        if ('form_builder' === rex_be_controller::getCurrentPagePart(1)) {
            $addon = rex_addon::get('form_builder');
            rex_view::addCssFile($addon->getAssetsUrl('form_builder_backend.css'));
            rex_view::addJsFile($addon->getAssetsUrl('form_builder_backend.js'));
        }
        // short text for the popup of the AddOn "Section Picker"
        rex_extension::register('SECTION_PICKER_DEFAULTS', static fn (rex_extension_point $ep) => $ep->getSubject() + ['form_builder' => [
            'group' => 'contact', 'title_de' => 'Formular', 'text_de' => 'Ein Formular aus dem AddOn „Formulare“, auch mit Datei-Upload.',
            'title_en' => 'Form', 'text_en' => 'A form from the AddOn "Forms", also with file upload.',
        ]]);
    }
} else {
    // before the page is built, so a redirect is still possible
    rex_extension::register('PACKAGES_INCLUDED', static function () {
        form_builder_send::handle();
    });
    // [form contact] in any text of the page
    rex_extension::register('OUTPUT_FILTER', static fn (rex_extension_point $ep) => form_builder::shortcodes((string) $ep->getSubject()));
}
