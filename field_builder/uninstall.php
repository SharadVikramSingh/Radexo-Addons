<?php

// sections that are still used on pages need this AddOn, so nothing may get lost by accident
$used = rex_sql::factory()->getArray('SELECT DISTINCT g.title FROM ' . rex::getTable('field_builder') . ' g JOIN ' . rex::getTable('article_slice') . ' s ON s.module_id = g.module_id AND g.module_id > 0');
if ($used) {
    throw new rex_functional_exception(rex_i18n::msg('field_builder_uninstall_used', implode(', ', array_column($used, 'title'))));
}

rex_sql_table::get(rex::getTable('field_builder'))->drop();
