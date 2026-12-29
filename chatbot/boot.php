<?php

rex_perm::register('chatbot[]');

if (rex::isBackend()) {
    if (rex::getUser() && 'chatbot' === rex_be_controller::getCurrentPagePart(1)) {
        $addon = rex_addon::get('chatbot');
        rex_view::addCssFile($addon->getAssetsUrl('chatbot_backend.css'));
        rex_view::addJsFile($addon->getAssetsUrl('chatbot_backend.js'));
    }
} elseif (chatbot::setting('active')) {
    rex_extension::register('OUTPUT_FILTER', static function (rex_extension_point $ep) {
        $html = (string) $ep->getSubject();
        $end = strripos($html, '</body>');

        return false === $end ? $html : substr($html, 0, $end) . chatbot::widget() . substr($html, $end);
    }, rex_extension::LATE);
}
