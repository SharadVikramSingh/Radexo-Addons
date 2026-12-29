<?php

rex_sql_table::get(rex::getTable('chatbot_answer'))
    ->ensurePrimaryIdColumn()
    ->ensureColumn(new rex_sql_column('clang_id', 'int(10) unsigned', false, '0'))
    ->ensureColumn(new rex_sql_column('question', 'varchar(255)'))
    ->ensureColumn(new rex_sql_column('keywords', 'text'))
    ->ensureColumn(new rex_sql_column('answer', 'text'))
    ->ensureColumn(new rex_sql_column('start', 'tinyint(1)', false, '0'))
    ->ensureColumn(new rex_sql_column('status', 'tinyint(1)', false, '1'))
    ->ensureColumn(new rex_sql_column('draft', 'tinyint(1)', false, '0'))
    ->ensureColumn(new rex_sql_column('hits', 'int(10) unsigned', false, '0'))
    ->ensureGlobalColumns()
    ->ensure();

// questions of visitors: to add missing answers and to limit misuse
rex_sql_table::get(rex::getTable('chatbot_question'))
    ->ensurePrimaryIdColumn()
    ->ensureColumn(new rex_sql_column('createdate', 'datetime'))
    ->ensureColumn(new rex_sql_column('clang_id', 'int(10) unsigned', false, '0'))
    ->ensureColumn(new rex_sql_column('question', 'varchar(500)'))
    ->ensureColumn(new rex_sql_column('result', 'varchar(10)', false, ''))
    ->ensureColumn(new rex_sql_column('reply', 'text', true))
    ->ensureColumn(new rex_sql_column('iphash', 'varchar(64)', false, ''))
    ->ensureIndex(new rex_sql_index('createdate', ['createdate']))
    ->ensure();

if (!rex_config::get('chatbot', 'secret')) {
    rex_config::set('chatbot', 'secret', bin2hex(random_bytes(32)));
}
