<?php

$csrf = rex_csrf_token::factory('chatbot');
$t = static fn (string $key, string|int ...$args): string => rex_i18n::msg('chatbot_' . $key, ...$args);
$providers = chatbot_ai::PROVIDERS;
$check = static function () use ($t): void {
    $problem = chatbot_ai::check();
    if ('' !== $problem) {
        echo rex_view::error($t('ai_check_failed') . '<br><code>' . rex_escape($problem) . '</code>');
        return;
    }
    $known = isset(rex_config::get('chatbot', 'ai_list', [])[chatbot_ai::provider()]);
    if ($known && !in_array(chatbot_ai::model(), chatbot_ai::models(chatbot_ai::provider()), true)) {
        echo rex_view::warning($t('ai_model_unknown', chatbot_ai::model()));
    } else {
        echo rex_view::success($t('ai_check_ok', chatbot_ai::model()));
    }
};
$checked = false;
if ('post' === rex_request_method()) {
    $func = rex_post('func', 'string');
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ('delete_key' === $func) {
        chatbot_ai::setKey(chatbot_ai::provider(), '');
        rex_config::set('chatbot', 'ai', false);
        rex_config::remove('chatbot', 'ai_problem');
        echo rex_view::success($t('ai_key_deleted'));
    } elseif ('check' === $func) {
        $checked = true;
        $check();
    } else {
        $errors = [];
        $old = chatbot_ai::provider() . chatbot::setting('ai_url');
        $provider = rex_post('ai_provider', 'string');
        $provider = isset($providers[$provider]) ? $provider : 'anthropic';
        rex_config::set('chatbot', 'ai_provider', $provider);

        $url = rtrim(trim(rex_post('ai_url', 'string')), '/');
        if ('' === $url || chatbot_ai::validUrl($url)) {
            // a key is never sent to another address than the one it was entered for
            if ($url !== chatbot::setting('ai_url')) {
                chatbot_ai::setKey('custom', '');
            }
            rex_config::set('chatbot', 'ai_url', $url);
        } else {
            $errors[] = $t('ai_url_error');
        }
        rex_config::set('chatbot', 'ai_name', mb_substr(trim(rex_post('ai_name', 'string')), 0, 80));

        $models = [];
        foreach (rex_post('ai_models', 'array', []) as $key => $model) {
            if (isset($providers[$key]) && is_string($model) && preg_match('~^[\w.:/@-]{1,120}$~', trim($model))) {
                $models[$key] = trim($model);
            }
        }
        rex_config::set('chatbot', 'ai_models', $models);
        $key = rex_post('ai_keys', 'array', [])[$provider] ?? '';
        $key = is_string($key) ? trim($key) : '';
        if ('' !== $key && (preg_match('/[^\x21-\x7e]/', $key) || !chatbot_ai::setKey($provider, $key))) {
            $errors[] = $t('ai_key_error');
        }
        $on = rex_post('ai', 'bool');
        rex_config::set('chatbot', 'ai', $on && chatbot_ai::complete());
        rex_config::set('chatbot', 'ai_hint', mb_substr(trim(rex_post('ai_hint', 'string')), 0, 2000));
        rex_config::set('chatbot', 'ai_day', max(1, min(100000, rex_post('ai_day', 'int'))));
        if ($old !== $provider . chatbot::setting('ai_url')) {
            rex_config::remove('chatbot', 'ai_problem');
        }
        if ($errors) {
            echo rex_view::error(implode('<br>', $errors));
        } elseif ($on && !chatbot_ai::complete()) {
            echo rex_view::warning($t('custom' === $provider ? 'ai_needs_custom' : 'ai_needs_key'));
        } else {
            echo rex_view::success($t('settings_saved'));
        }
        if ('' !== $key && !$errors && chatbot_ai::complete()) {
            $checked = true;
            $check();
        }
    }
}
$problem = (string) rex_config::get('chatbot', 'ai_problem', '');
if ('' !== $problem && !$checked) {
    echo rex_view::warning($t('ai_problem') . '<br><code>' . rex_escape($problem) . '</code>');
}
$current = chatbot_ai::provider();
$link = static fn (string $url): string => '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . rex_escape(rtrim((string) preg_replace('~^https://~', '', $url), '/')) . '</a>';
?>
<div class="cbb">
    <div class="cbb-box"><p><?= $t('ai_text') ?></p><ul><li><?= $t('ai_point_1') ?></li><li><?= $t('ai_point_2') ?></li><li><?= $t('ai_point_3') ?></li><li><?= $t('ai_point_4') ?></li></ul></div>
    <form action="<?= rex_url::currentBackendPage() ?>" method="post" autocomplete="off">
        <?= $csrf->getHiddenField() ?>
        <div class="cbb-box"><label class="cbb-check cbb-big"><input type="checkbox" name="ai" value="1"<?= chatbot::setting('ai') ? ' checked' : '' ?>> <?= $t('ai_on') ?></label></div>

        <fieldset class="cbb-providers"><legend><?= $t('ai_provider') ?></legend>
            <?php foreach ($providers as $id => $p) { ?>
                <label><input type="radio" name="ai_provider" value="<?= $id ?>"<?= $id === $current ? ' checked' : '' ?>> <span><b><?= $p['name'] ?: $t('ai_custom') ?></b><small><?= $p['company'] ?: $t('ai_custom_text') ?><?= 'custom' !== $id && chatbot_ai::hasKey($id) ? ' · ' . $t('ai_has_key') : '' ?></small></span></label>
            <?php } ?>
        </fieldset>

        <?php foreach ($providers as $id => $p) {
            $has = chatbot_ai::hasKey($id); ?>
            <div class="cbb-box" data-cbb-provider="<?= $id ?>"<?= $id === $current ? '' : ' hidden' ?>>
                <?php if ('custom' === $id) { ?>
                    <div class="cbb-line"><label for="cbb-name"><?= $t('ai_name') ?></label><input class="form-control" id="cbb-name" name="ai_name" maxlength="80" value="<?= rex_escape(chatbot::setting('ai_name')) ?>"><small><?= $t('ai_name_hint') ?></small></div>
                    <div class="cbb-line"><label for="cbb-url"><?= $t('ai_url') ?></label><input class="form-control" id="cbb-url" name="ai_url" placeholder="https://api.example.com/v1" value="<?= rex_escape(chatbot::setting('ai_url')) ?>"><small><?= $t('ai_url_hint') ?></small></div>
                <?php } ?>
                <div class="cbb-line"><label for="cbb-key-<?= $id ?>"><?= $t('ai_key') ?></label><input class="form-control" type="password" id="cbb-key-<?= $id ?>" name="ai_keys[<?= $id ?>]" autocomplete="new-password" placeholder="<?= $has ? $t('ai_key_saved') : '' ?>"><small><?= $t('ai_key_hint') ?> <?= $p['keys'] ? $t('ai_key_link') . ' ' . $link($p['keys']) : $t('ai_key_custom') ?></small></div>
                <div class="cbb-line"><label for="cbb-model-<?= $id ?>"><?= $t('ai_model') ?></label><input class="form-control" id="cbb-model-<?= $id ?>" name="ai_models[<?= $id ?>]" maxlength="120" list="cbb-list-<?= $id ?>" spellcheck="false" value="<?= rex_escape(chatbot_ai::model($id)) ?>">
                    <datalist id="cbb-list-<?= $id ?>"><?php foreach (chatbot_ai::models($id) as $model) { ?><option value="<?= rex_escape($model) ?>"></option><?php } ?></datalist>
                    <?php if ($p['models']) { ?><small><?= $t('ai_model_suggestions') ?> <?php foreach ($p['models'] as $model) { ?><button type="button" class="cbb-tag" data-cbb-model="<?= $model ?>"><?= $model ?></button> <?php } ?></small><?php } ?>
                    <small><?= $t('ai_model_hint') ?> <?= $p['prices'] ? $t('ai_prices') . ' ' . $link($p['prices']) : '' ?></small></div>
                <p class="cbb-note"><?= $t('ai_note_' . $id) ?></p>
            </div>
        <?php } ?>

        <div class="cbb-box">
            <div class="cbb-line"><label for="cbb-day"><?= $t('ai_day') ?></label><input class="form-control cbb-short" type="number" min="1" max="100000" id="cbb-day" name="ai_day" value="<?= (int) chatbot::setting('ai_day') ?>"><small><?= $t('ai_day_hint') ?></small></div>
            <div class="cbb-line"><label for="cbb-hint"><?= $t('ai_hint') ?></label><textarea class="form-control" id="cbb-hint" name="ai_hint" rows="3" maxlength="2000"><?= "\n" . rex_escape(chatbot::setting('ai_hint')) ?></textarea><small><?= $t('ai_hint_hint') ?></small></div>
        </div>
        <p class="cbb-actions"><button class="btn btn-save"><?= $t('save') ?></button></p>
    </form>
    <?php if (chatbot_ai::complete()) { ?>
        <form class="cbb-inline" action="<?= rex_url::currentBackendPage() ?>" method="post"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="check"><button class="btn btn-default"><?= $t('ai_check') ?></button></form>
    <?php } if (chatbot_ai::hasKey()) { ?>
        <form class="cbb-inline" action="<?= rex_url::currentBackendPage() ?>" method="post" data-cbb-confirm="<?= $t('ai_key_delete_confirm') ?>"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="delete_key"><button class="btn btn-delete"><?= $t('ai_key_delete', $providers[$current]['name'] ?: chatbot_ai::company()) ?></button></form>
    <?php } ?>
</div>
