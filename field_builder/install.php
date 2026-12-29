<?php

rex_sql_table::get(rex::getTable('field_builder'))
    ->ensurePrimaryIdColumn()
    ->ensureColumn(new rex_sql_column('name', 'varchar(60)'))
    ->ensureColumn(new rex_sql_column('title', 'varchar(120)'))
    ->ensureColumn(new rex_sql_column('description', 'varchar(255)', false, ''))
    ->ensureColumn(new rex_sql_column('fields', 'mediumtext'))
    ->ensureColumn(new rex_sql_column('template', 'mediumtext'))
    ->ensureColumn(new rex_sql_column('auto', 'tinyint(1)', false, '1'))
    ->ensureColumn(new rex_sql_column('module_id', 'int(10) unsigned', false, '0'))
    ->ensureGlobalColumns()
    ->ensureIndex(new rex_sql_index('name', ['name'], rex_sql_index::UNIQUE))
    ->ensure();

// writes the shorter module code of version 1.1
if (class_exists('field_builder')) {
    field_builder::updateModules();
}
