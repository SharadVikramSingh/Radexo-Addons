<?php

$module = rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('module') . " WHERE `key` = 'form_builder'")[0]['id'] ?? 0;
if ($module && rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ? LIMIT 1', [$module])) {
    throw new rex_functional_exception(rex_i18n::msg('form_builder_uninstall_used'));
}
rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('module') . ' WHERE id = ?', [$module]);
// forms, messages and attachments stay in the database and in redaxo/data, so nothing gets lost by accident (see README)
