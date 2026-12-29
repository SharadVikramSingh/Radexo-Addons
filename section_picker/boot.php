<?php

if (!rex::isBackend()) {
    return;
}

if (rex::getUser()) {
    rex_perm::register('section_picker[]');

    $addon = rex_addon::get('section_picker');
    rex_view::addCssFile($addon->getAssetsUrl('section_picker.css'));
    rex_view::addJsFile($addon->getAssetsUrl('section_picker.js'));

    // hands images, texts and colours to the popup; the normal list stays in the page and is used by the popup
    rex_extension::register('STRUCTURE_CONTENT_MODULE_SELECT', section_picker::addPopupData(...), rex_extension::LATE);
}

// keeps preview images from being deleted in the media pool by accident
rex_extension::register('MEDIA_IS_IN_USE', section_picker::mediaIsInUse(...));
