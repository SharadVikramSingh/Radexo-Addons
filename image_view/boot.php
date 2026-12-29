<?php

if (!rex::isBackend() || !rex::getUser()) {
    return;
}

$addon = rex_addon::get('image_view');
rex_view::addCssFile($addon->getAssetsUrl('image_view.css'));
rex_view::addJsFile($addon->getAssetsUrl('image_view.js'));

// start view, size and pages for image_view.js
rex_view::setJsProperty('image_view', [
    'mode' => $addon->getConfig('mode'),
    'size' => (int) $addon->getConfig('size'),
    'areas' => array_values(array_filter(['content', 'mediapool', 'other'], static fn ($area) => (bool) $addon->getConfig($area))),
    'texts' => [
        'label' => rex_i18n::rawMsg('image_view_label'),
        'normal' => rex_i18n::rawMsg('image_view_normal'),
        'small' => rex_i18n::rawMsg('image_view_small'),
        'hide' => rex_i18n::rawMsg('image_view_hide'),
    ],
]);
