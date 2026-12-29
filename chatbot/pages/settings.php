<?php

$csrf = rex_csrf_token::factory('chatbot');
$t = static fn (string $key, string|int ...$args): string => rex_i18n::msg('chatbot_' . $key, ...$args);
$colors = ['main', 'main_text', 'head', 'head_text'];
if ('post' === rex_request_method()) {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        rex_config::set('chatbot', 'active', rex_post('active', 'bool'));
        rex_config::set('chatbot', 'position', 'left' === rex_post('position', 'string') ? 'left' : 'right');
        rex_config::set('chatbot', 'bottom', max(0, min(400, rex_post('bottom', 'int'))));
        rex_config::set('chatbot', 'contact', rex_post('contact', 'int'));
        rex_config::set('chatbot', 'whatsapp', (string) preg_replace('/[^\d+ ]/', '', rex_post('whatsapp', 'string')));
        rex_config::set('chatbot', 'keep', max(0, min(3650, rex_post('keep', 'int'))));
        foreach ($colors as $key) {
            rex_config::set('chatbot', 'color_' . $key, chatbot::color(rex_post('color_' . $key, 'string'), chatbot::SETTINGS['color_' . $key]));
        }
        $texts = [];
        foreach (rex_post('texts', 'array', []) as $clang => $list) {
            if (rex_clang::exists((int) $clang) && is_array($list)) {
                foreach (array_keys(chatbot::TEXTS['de']) as $key) {
                    $value = is_string($list[$key] ?? null) ? trim($list[$key]) : '';
                    // unchanged texts stay empty, so later versions can improve them
                    $default = chatbot::TEXTS[str_starts_with(rex_clang::get((int) $clang)->getCode(), 'de') ? 'de' : 'en'][$key];
                    $texts[(int) $clang][$key] = $value === $default ? '' : mb_substr($value, 0, 600);
                }
            }
        }
        rex_config::set('chatbot', 'texts', $texts);
        echo rex_view::success($t('settings_saved'));
    }
}
$s = static fn (string $key) => chatbot::setting($key);
?>
<form action="<?= rex_url::currentBackendPage() ?>" method="post" class="cbb">
    <?= $csrf->getHiddenField() ?>
    <div class="cbb-box"><label class="cbb-check cbb-big"><input type="checkbox" name="active" value="1"<?= $s('active') ? ' checked' : '' ?>> <?= $t('active') ?></label></div>

    <h3><?= $t('look') ?></h3>
    <div class="cbb-box">
        <div class="cbb-cols">
            <?php foreach ($colors as $key) { ?>
                <div class="cbb-line"><label for="cbb-<?= $key ?>"><?= $t('color_' . $key) ?></label><input type="color" class="cbb-color" id="cbb-<?= $key ?>" name="color_<?= $key ?>" value="<?= rex_escape($s('color_' . $key)) ?>"></div>
            <?php } ?>
        </div>
        <div class="cbb-cols">
            <div class="cbb-line"><label for="cbb-position"><?= $t('position') ?></label><select class="form-control" id="cbb-position" name="position"><option value="right"><?= $t('right') ?></option><option value="left"<?= 'left' === $s('position') ? ' selected' : '' ?>><?= $t('left') ?></option></select></div>
            <div class="cbb-line"><label for="cbb-bottom"><?= $t('bottom') ?></label><input class="form-control" type="number" min="0" max="400" id="cbb-bottom" name="bottom" value="<?= (int) $s('bottom') ?>"><small><?= $t('bottom_hint') ?></small></div>
        </div>
    </div>

    <h3><?= $t('no_answer') ?></h3>
    <div class="cbb-box cbb-cols">
        <div class="cbb-line"><span class="cbb-label"><?= $t('contact') ?></span><?= rex_var_link::getWidget(1, 'contact', (int) $s('contact')) ?><small><?= $t('contact_hint') ?></small></div>
        <div class="cbb-line"><label for="cbb-whatsapp"><?= $t('whatsapp') ?></label><input class="form-control" id="cbb-whatsapp" name="whatsapp" value="<?= rex_escape($s('whatsapp')) ?>"><small><?= $t('whatsapp_hint') ?></small></div>
    </div>

    <h3><?= $t('texts') ?></h3>
    <?php foreach (rex_clang::getAll() as $clang) {
        $texts = chatbot::texts($clang->getId()); ?>
        <details class="cbb-box"<?= rex_clang::getStartId() === $clang->getId() ? ' open' : '' ?>><summary><?= rex_escape($clang->getName()) ?></summary>
            <?php foreach (array_keys(chatbot::TEXTS['de']) as $key) {
                $long = in_array($key, ['fallback', 'ai_ask'], true);
                $attr = 'class="form-control" id="cbb-' . $clang->getId() . $key . '" name="texts[' . $clang->getId() . '][' . $key . ']"'; ?>
                <div class="cbb-line"><label for="cbb-<?= $clang->getId() . $key ?>"><?= $t('text_' . $key) ?></label><?= $long ? "<textarea rows=\"3\" $attr>\n" . rex_escape($texts[$key]) . '</textarea>' : "<input $attr value=\"" . rex_escape($texts[$key]) . '">' ?></div>
            <?php } ?>
        </details>
    <?php } ?>

    <h3><?= $t('privacy') ?></h3>
    <div class="cbb-box"><div class="cbb-line"><label for="cbb-keep"><?= $t('keep') ?></label><input class="form-control cbb-short" type="number" min="0" max="3650" id="cbb-keep" name="keep" value="<?= (int) $s('keep') ?>"><small><?= $t('keep_hint') ?></small></div></div>
    <p class="cbb-actions"><button class="btn btn-save"><?= $t('save') ?></button></p>
</form>
