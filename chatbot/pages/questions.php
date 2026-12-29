<?php

$csrf = rex_csrf_token::factory('chatbot');
$t = static fn (string $key, string|int ...$args): string => rex_i18n::msg('chatbot_' . $key, ...$args);
$table = rex::getTable('chatbot_question');
$func = rex_post('func', 'string');
chatbot::cleanUp();
if ('' !== $func) {
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ('delete' === $func) {
        rex_sql::factory()->setQuery("DELETE FROM $table WHERE id = ?", [rex_post('id', 'int')]);
    } elseif ('delete_all' === $func) {
        rex_sql::factory()->setQuery("DELETE FROM $table");
        echo rex_view::success($t('questions_deleted'));
    }
}
$show = 'all' === rex_get('show', 'string') ? 'all' : 'open';
$open = "result IN ('none', 'ai', 'ai_none')";
$rows = rex_sql::factory()->getArray("SELECT * FROM $table" . ('open' === $show ? " WHERE $open" : '') . ' ORDER BY createdate DESC, id DESC LIMIT 200');
$counts = rex_sql::factory()->getArray("SELECT COUNT(*) c, COALESCE(SUM($open), 0) o FROM $table")[0];
$keep = (int) chatbot::setting('keep');
?>
<div class="cbb">
    <p><?= $t('questions_text') ?> <?= $keep ? $t('questions_keep', $keep) : $t('questions_keep_always') ?></p>
    <p class="cbb-top">
        <a class="btn <?= 'open' === $show ? 'btn-primary' : 'btn-default' ?>" href="<?= rex_url::currentBackendPage() ?>"><?= $t('questions_open') ?> (<?= $counts['o'] ?>)</a>
        <a class="btn <?= 'all' === $show ? 'btn-primary' : 'btn-default' ?>" href="<?= rex_url::currentBackendPage(['show' => 'all']) ?>"><?= $t('questions_all') ?> (<?= $counts['c'] ?>)</a>
    </p>
    <?php if (!$rows) { ?>
        <div class="cbb-box cbb-empty"><p><?= $t('questions_none') ?></p></div>
    <?php } else { ?>
        <div class="cbb-scroll"><table class="table table-hover cbb-table">
            <thead><tr><th><?= $t('question') ?></th><th><?= $t('language') ?></th><th><?= $t('date') ?></th><th><?= $t('result') ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><b><?= rex_escape($row['question']) ?></b><?php if ('' !== (string) $row['reply']) { ?><small><?= $t('ai_said') ?> <?= rex_escape($row['reply']) ?></small><?php } ?></td>
                    <td><?= rex_escape(rex_clang::get((int) $row['clang_id'])?->getName() ?? '–') ?></td>
                    <td class="cbb-nowrap"><?= rex_formatter::intlDateTime($row['createdate'], [IntlDateFormatter::SHORT, IntlDateFormatter::SHORT]) ?></td>
                    <td><?= $t('result_' . $row['result']) ?></td>
                    <td class="cbb-nowrap">
                        <?php if (in_array($row['result'], ['none', 'ai', 'ai_none', 'choice'], true)) { ?><a class="btn btn-xs btn-save" href="<?= rex_url::backendPage('chatbot/answers', ['func' => 'add', 'question' => $row['question'], 'lang' => $row['clang_id'], 'from' => $row['id']]) ?>"><?= $t('questions_answer') ?></a><?php } ?>
                        <form class="cbb-inline" action="<?= rex_url::currentBackendPage(['show' => $show]) ?>" method="post"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-xs btn-delete" title="<?= $t('delete') ?>" aria-label="<?= $t('delete') ?>"><i class="rex-icon rex-icon-delete"></i></button></form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
        <form action="<?= rex_url::currentBackendPage() ?>" method="post" data-cbb-confirm="<?= $t('questions_delete_confirm') ?>"><?= $csrf->getHiddenField() ?><input type="hidden" name="func" value="delete_all"><button class="btn btn-delete"><?= $t('questions_delete') ?></button></form>
    <?php } ?>
</div>
