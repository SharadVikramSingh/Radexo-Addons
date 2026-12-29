<?php

$csrf = rex_csrf_token::factory('chatbot');
$func = rex_request('func', 'string');
$id = rex_request('id', 'int');
$t = static fn (string $key, string|int ...$args): string => rex_i18n::msg('chatbot_' . $key, ...$args);
$post = 'post' === rex_request_method();
$valid = !$post || $csrf->isValid();
if (!$valid) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
}
$isAdmin = rex::getUser()->isAdmin();
$load = static fn (): array => array_column(chatbot::answers(0, true), null, 'id');
$all = $load();
$edit = null;
$errors = [];

// first start: look through the website once
if (!rex_config::get('chatbot', 'reviewed')) {
    rex_config::set('chatbot', 'reviewed', true);
    if (!$all) {
        $count = chatbot_texts::firstReview();
        $all = $load();
        echo $count ? rex_view::success($t('reviewed', $count)) : rex_view::info($t('reviewed_none'));
    }
}

// one page after the other, called by chatbot_backend.js
if ($post && 'write' === $func) {
    $count = $valid && $isAdmin && chatbot_ai::complete() ? chatbot_ai::suggest(rex_post('article', 'int'), rex_post('lang', 'int')) : null;
    rex_response::sendJson(['count' => $count, 'problem' => null === $count ? (string) rex_config::get('chatbot', 'ai_problem', rex_i18n::msg('csrf_token_invalid')) : '']);
    exit;
}

if ($post && $valid && 'save' === $func) {
    $edit = ['id' => $id, 'clang_id' => rex_post('clang_id', 'int'), 'question' => trim(rex_post('question', 'string')), 'keywords' => rex_post('keywords', 'string'), 'answer' => rex_post('answer', 'string'), 'start' => rex_post('start', 'bool'), 'status' => rex_post('status', 'bool')];
    if ('' === $edit['question'] || mb_strlen($edit['question']) > 255) {
        $errors[] = $t('error_question');
    }
    if ('' === trim($edit['answer'])) {
        $errors[] = $t('error_answer');
    }
    if ($edit['clang_id'] && !rex_clang::exists($edit['clang_id'])) {
        $edit['clang_id'] = 0;
    }
    if (!$errors && (!$id || isset($all[$id]))) {
        chatbot::saveAnswer($edit, $id);
        if ($from = rex_post('from', 'int')) {
            rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('chatbot_question') . ' WHERE id = ?', [$from]);
        }
        echo rex_view::success($t('saved'));
        $edit = null;
    }
} elseif ($post && $valid && 'delete' === $func && isset($all[$id])) {
    rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('chatbot_answer') . ' WHERE id = ?', [$id]);
    echo rex_view::success($t('deleted'));
} elseif ($post && $valid && 'toggle' === $func && isset($all[$id])) {
    chatbot::saveAnswer(['status' => !$all[$id]['status'], 'draft' => false] + $all[$id], $id);
} elseif ($post && $valid && in_array($func, ['drafts_on', 'drafts_delete'], true)) {
    $sql = rex_sql::factory();
    $sql->setQuery('drafts_on' === $func ? 'UPDATE ' . rex::getTable('chatbot_answer') . ' SET status = 1, draft = 0 WHERE draft = 1' : 'DELETE FROM ' . rex::getTable('chatbot_answer') . ' WHERE draft = 1');
    echo rex_view::success($t($func . '_done', (int) $sql->getRows()));
} elseif ($post && $valid && 'import' === $func) {
    $chosen = array_flip(rex_post('faq', 'array', []));
    $count = 0;
    foreach (chatbot_texts::faq() as $item) {
        if (isset($chosen[md5($item['clang_id'] . $item['question'])])) {
            chatbot::saveAnswer($item);
            ++$count;
        }
    }
    echo rex_view::success($t('imported', $count));
} elseif ('add' === $func) {
    $edit = ['id' => 0, 'clang_id' => count(rex_clang::getAll()) > 1 ? rex_get('lang', 'int', rex_clang::getStartId()) : 0, 'question' => mb_substr(rex_get('question', 'string'), 0, 255), 'keywords' => '', 'answer' => '', 'start' => false, 'status' => true];
} elseif ('edit' === $func) {
    $edit = $all[$id] ?? null;
}
if ($errors) {
    echo rex_view::error(implode('<br>', $errors));
}

// ---------------------------------------------------------------- edit one answer
if ($edit) {
    $options = '<option value="0">' . $t('all_languages') . '</option>';
    foreach (rex_clang::getAll() as $clang) {
        $options .= '<option value="' . $clang->getId() . '"' . ($clang->getId() === $edit['clang_id'] ? ' selected' : '') . '>' . rex_escape($clang->getName()) . '</option>';
    }
    ?>
    <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="cbb">
        <?= $csrf->getHiddenField() ?>
        <input type="hidden" name="func" value="save"><input type="hidden" name="id" value="<?= $edit['id'] ?>"><input type="hidden" name="from" value="<?= rex_request('from', 'int') ?>">
        <div class="cbb-box">
            <div class="cbb-line"><label for="cbb-question"><?= $t('question') ?></label><input class="form-control" id="cbb-question" name="question" maxlength="255" required value="<?= rex_escape($edit['question']) ?>"><small><?= $t('question_hint') ?></small></div>
            <div class="cbb-line"><label for="cbb-keywords"><?= $t('keywords') ?></label><textarea class="form-control" id="cbb-keywords" name="keywords" rows="3"><?= "\n" . rex_escape($edit['keywords']) ?></textarea><small><?= $t('keywords_hint') ?></small></div>
            <div class="cbb-line"><label for="cbb-answer"><?= $t('answer') ?></label><textarea class="form-control" id="cbb-answer" name="answer" rows="7" required><?= "\n" . rex_escape($edit['answer']) ?></textarea><small><?= $t('answer_hint') ?></small></div>
            <div class="cbb-line"><label for="cbb-clang"><?= $t('language') ?></label><select class="form-control" id="cbb-clang" name="clang_id"><?= $options ?></select></div>
            <label class="cbb-check"><input type="checkbox" name="start" value="1"<?= $edit['start'] ? ' checked' : '' ?>> <?= $t('start') ?></label>
            <label class="cbb-check"><input type="checkbox" name="status" value="1"<?= $edit['status'] ? ' checked' : '' ?>> <?= $t('status') ?></label>
        </div>
        <p class="cbb-actions"><button class="btn btn-save"><?= $t('save') ?></button> <a class="btn btn-abort" href="<?= rex_url::currentBackendPage() ?>"><?= $t('cancel') ?></a></p>
    </form>
    <?php
    return;
}

// ---------------------------------------------------------------- take over FAQ
if ('faq' === $func) {
    $found = chatbot_texts::faq();
    if (!$found) {
        echo rex_view::info($t('faq_none'));
    } else {
        ?>
        <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="cbb">
            <?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="import">
            <p><?= $t('faq_text', count($found)) ?></p>
            <label class="cbb-check"><input type="checkbox" data-cbb-all checked> <b><?= $t('faq_all') ?></b></label>
            <div class="cbb-box cbb-faq">
                <?php foreach ($found as $item) { ?>
                    <label><input type="checkbox" name="faq[]" value="<?= md5($item['clang_id'] . $item['question']) ?>" checked> <span><b><?= rex_escape($item['question']) ?></b><small><?= rex_escape(rex_clang::get($item['clang_id'])->getName() . ' · ' . $item['page']) ?></small></span></label>
                <?php } ?>
            </div>
            <p class="cbb-actions"><button class="btn btn-save"><?= $t('faq_button') ?></button> <a class="btn btn-abort" href="<?= rex_url::currentBackendPage() ?>"><?= $t('cancel') ?></a></p>
        </form>
        <?php
        return;
    }
}

// ---------------------------------------------------------------- suggestions by the AI
if ('review' === $func && $isAdmin) {
    if (!chatbot_ai::complete()) {
        echo rex_view::info($t('write_no_ai') . ' <a href="' . rex_url::backendPage('chatbot/ai') . '">' . $t('ai') . '</a>');
    } else {
        ?>
        <form action="<?= rex_url::currentBackendPage() ?>" method="post" class="cbb" data-cbb-write>
            <?= $csrf->getHiddenField() ?>
            <p><?= $t('write_text', chatbot_ai::company(), chatbot_ai::model()) ?></p>
            <label class="cbb-check"><input type="checkbox" data-cbb-all checked> <b><?= $t('faq_all') ?></b></label>
            <div class="cbb-box cbb-faq">
                <?php foreach (rex_clang::getAll() as $clang) {
                    foreach (chatbot_texts::pages($clang->getId()) as $articleId => $page) {
                        if (mb_strlen(trim($page['text'])) < 200) {
                            continue;
                        } ?>
                        <label><input type="checkbox" name="faq[]" value="<?= $articleId ?>" data-lang="<?= $clang->getId() ?>" checked> <span><b><?= rex_escape($page['article']->getName()) ?></b><small><?= rex_escape($clang->getName()) ?></small></span></label>
                    <?php }
                } ?>
            </div>
            <p class="cbb-progress" role="status" data-running="<?= $t('write_running') ?>" data-stopped="<?= $t('write_stopped') ?>" hidden><progress max="1" value="0"></progress> <span></span></p>
            <p class="cbb-actions"><button class="btn btn-save"><?= $t('write_button') ?></button> <a class="btn btn-abort" href="<?= rex_url::currentBackendPage() ?>"><?= $t('back') ?></a></p>
        </form>
        <?php
        return;
    }
}

// ---------------------------------------------------------------- try it, list of all answers
$all = $load();
$try = trim(rex_get('try', 'string'));
$tryLang = rex_get('lang', 'int', rex_clang::getStartId());
$tryLang = rex_clang::exists($tryLang) ? $tryLang : rex_clang::getStartId();
$languages = '';
foreach (rex_clang::getAll() as $clang) {
    $languages .= '<option value="' . $clang->getId() . '"' . ($clang->getId() === $tryLang ? ' selected' : '') . '>' . rex_escape($clang->getName()) . '</option>';
}
?>
<div class="cbb">
    <p class="cbb-top">
        <a class="btn btn-save" href="<?= rex_url::currentBackendPage(['func' => 'add']) ?>"><i class="rex-icon fa-plus"></i> <?= $t('add') ?></a>
        <a class="btn btn-default" href="<?= rex_url::currentBackendPage(['func' => 'faq']) ?>"><i class="rex-icon fa-download"></i> <?= $t('faq') ?></a>
        <?php if ($isAdmin) { ?><a class="btn btn-default" href="<?= rex_url::currentBackendPage(['func' => 'review']) ?>"><i class="rex-icon fa-magic"></i> <?= $t('write') ?></a><?php } ?>
    </p>
    <?php if ($drafts = count(array_filter($all, static fn ($a) => $a['draft']))) { ?>
        <div class="cbb-box cbb-drafts"><p><b><?= $t('drafts', $drafts) ?></b><br><?= $t('drafts_text') ?></p>
            <form class="cbb-inline" action="<?= rex_url::currentBackendPage() ?>" method="post"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="drafts_on"><button class="btn btn-save"><?= $t('drafts_on') ?></button></form>
            <form class="cbb-inline" action="<?= rex_url::currentBackendPage() ?>" method="post" data-cbb-confirm="<?= $t('drafts_delete_confirm') ?>"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="drafts_delete"><button class="btn btn-default"><?= $t('drafts_delete') ?></button></form>
        </div>
    <?php } ?>
    <form action="<?= rex_url::backendController() ?>" method="get" class="cbb-box cbb-try">
        <input type="hidden" name="page" value="chatbot/answers">
        <label for="cbb-try"><?= $t('try') ?></label>
        <div><input class="form-control" id="cbb-try" name="try" maxlength="300" placeholder="<?= $t('try_placeholder') ?>" value="<?= rex_escape($try) ?>">
        <?php if (count(rex_clang::getAll()) > 1) { ?><select class="form-control" name="lang" aria-label="<?= $t('language') ?>"><?= $languages ?></select><?php } ?>
        <button class="btn btn-default"><?= $t('try_button') ?></button></div>
        <?php if ('' !== $try) {
            $current = rex_clang::getCurrentId();
            rex_clang::setCurrentId($tryLang);
            $reply = chatbot::reply($try, $tryLang, log: false);
            rex_clang::setCurrentId($current); ?>
            <div class="cbb-reply"><small><?= $t('result_' . $reply['type']) ?></small><?= $reply['html'] ?>
            <?php if (isset($reply['choices'])) { ?><ul><?php foreach ($reply['choices'] as $choice) { ?><li><a href="<?= rex_url::currentBackendPage(['func' => 'edit', 'id' => $choice['id']]) ?>"><?= rex_escape($choice['text']) ?></a></li><?php } ?></ul><?php } ?></div>
        <?php } ?>
    </form>
    <?php if (!$all) { ?>
        <div class="cbb-box cbb-empty"><p><?= $t('empty') ?></p></div>
    <?php } else { ?>
        <p><input class="form-control cbb-search" type="search" placeholder="<?= $t('search') ?>" aria-label="<?= $t('search') ?>" data-cbb-search></p>
        <div class="cbb-scroll"><table class="table table-hover cbb-table">
            <thead><tr><th><?= $t('question') ?></th><th><?= $t('language') ?></th><th><?= $t('start_short') ?></th><th><?= $t('hits') ?></th><th><?= $t('visible') ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($all as $a) { ?>
                <tr<?= $a['status'] ? '' : ' class="is-off"' ?>>
                    <td><?= $a['draft'] ? '<span class="cbb-new">' . $t('draft') . '</span> ' : '' ?><a href="<?= rex_url::currentBackendPage(['func' => 'edit', 'id' => $a['id']]) ?>"><b><?= rex_escape($a['question']) ?></b></a><small><?= rex_escape(mb_strimwidth(str_replace("\n", ' ', $a['answer']), 0, 130, ' …')) ?></small></td>
                    <td><?= $a['clang_id'] ? rex_escape(rex_clang::get($a['clang_id'])?->getName() ?? '–') : $t('all_languages') ?></td>
                    <td><?= $a['start'] ? '<i class="rex-icon fa-star" title="' . $t('start_short') . '"></i>' : '' ?></td>
                    <td><?= $a['hits'] ?></td>
                    <td><form action="<?= rex_url::currentBackendPage() ?>" method="post"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="toggle"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-xs <?= $a['status'] ? 'btn-success' : 'btn-default' ?>"><?= $t($a['status'] ? 'on' : 'off') ?></button></form></td>
                    <td><form action="<?= rex_url::currentBackendPage() ?>" method="post" data-cbb-confirm="<?= $t('delete_confirm') ?>"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-xs btn-delete" title="<?= $t('delete') ?>" aria-label="<?= $t('delete') ?>"><i class="rex-icon rex-icon-delete"></i></button></form></td>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
    <?php } ?>
</div>
