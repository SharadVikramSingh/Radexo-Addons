<?php

echo rex_view::title(rex_i18n::msg('chatbot_title'));
if (!chatbot::setting('active') && 'help' !== rex_be_controller::getCurrentPagePart(2)) {
    echo rex_view::info(rex_i18n::msg('chatbot_is_off') . (rex::getUser()->isAdmin() ? ' <a href="' . rex_url::backendPage('chatbot/settings') . '">' . rex_i18n::msg('chatbot_to_settings') . '</a>' : ''));
}
rex_be_controller::includeCurrentPageSubPath();
