<?php

rex_sql_table::get(rex::getTable('form_builder'))
    ->ensurePrimaryIdColumn()
    ->ensureColumn(new rex_sql_column('name', 'varchar(60)'))
    ->ensureColumn(new rex_sql_column('title', 'varchar(120)'))
    ->ensureColumn(new rex_sql_column('fields', 'mediumtext'))
    ->ensureColumn(new rex_sql_column('settings', 'mediumtext'))
    ->ensureGlobalColumns()
    ->ensureIndex(new rex_sql_index('name', ['name'], rex_sql_index::UNIQUE))
    ->ensure();

rex_sql_table::get(rex::getTable('form_builder_message'))
    ->ensurePrimaryIdColumn()
    ->ensureColumn(new rex_sql_column('form', 'varchar(60)'))
    ->ensureColumn(new rex_sql_column('createdate', 'datetime'))
    ->ensureColumn(new rex_sql_column('lang', 'varchar(10)', false, ''))
    ->ensureColumn(new rex_sql_column('page', 'varchar(500)', false, ''))
    ->ensureColumn(new rex_sql_column('email', 'varchar(200)', false, ''))
    ->ensureColumn(new rex_sql_column('iphash', 'varchar(64)', false, ''))
    ->ensureColumn(new rex_sql_column('data', 'mediumtext'))
    ->ensureColumn(new rex_sql_column('files', 'text'))
    ->ensureColumn(new rex_sql_column('status', 'varchar(10)', false, 'new'))
    ->ensureColumn(new rex_sql_column('error', 'text', true))
    ->ensureColumn(new rex_sql_column('seen', 'tinyint(1)', false, '0'))
    ->ensureIndex(new rex_sql_index('form', ['form', 'createdate']))
    ->ensure();

if (!rex_config::get('form_builder', 'secret')) {
    rex_config::set('form_builder', 'secret', bin2hex(random_bytes(32)));
}

// one module for all forms: choose a form under "Add slice"
$table = rex::getTable('module');
$sql = rex_sql::factory()->setTable($table)
    ->setValue('input', "<?php\n// Created by the AddOn \"form_builder\".\necho form_builder::moduleInput('REX_VALUE[1]', 'REX_VALUE[2]', 'REX_VALUE[3]');\n")
    ->setValue('output', "<?php\n// Created by the AddOn \"form_builder\". Without the AddOn this section is empty.\nif (class_exists('form_builder')) {\n    echo form_builder::moduleOutput('REX_VALUE[id=1 output=html]', 'REX_VALUE[id=2 output=html]', 'REX_VALUE[id=3 output=html]');\n}\n")
    ->addGlobalUpdateFields();
if (rex_sql::factory()->getArray("SELECT id FROM $table WHERE `key` = 'form_builder'")) {
    $sql->setWhere(['key' => 'form_builder'])->update();
} else {
    $numbers = array_filter(array_map(static fn ($m) => preg_match('/^(\d+)\s*·/u', $m['name'], $n) ? (int) $n[1] : 0, rex_sql::factory()->getArray("SELECT name FROM $table")));
    $sql->setValue('name', ($numbers ? sprintf('%02d · ', max($numbers) + 1) : '') . 'Formular / Form')
        ->setValue('key', 'form_builder')->addGlobalCreateFields()->insert();
}
