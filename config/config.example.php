<?php
/**
 * Скопируйте в config.php и заполните данные от хостинга.
 * config.php не коммитится и не должен попадать в публичный доступ.
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'travel_crm',
        'user' => 'db_user',
        'pass' => 'db_password',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'Travel CRM',
        'base_url' => '', // например '/crm' если в подпапке, иначе ''
        'timezone' => 'Asia/Bishkek',
        'session_name' => 'tc_session',
    ],
];
