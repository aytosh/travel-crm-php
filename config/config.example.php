<?php
/**
 * Скопируйте в config.php и заполните данные от хостинга.
 * config.php НЕ коммитится и не должен быть доступен из web.
 */
return [
    'db' => [
        'driver' => 'mysql',          // 'mysql' на проде, 'sqlite' только для локали
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'travel_crm',
        'user' => 'db_user',
        'pass' => 'db_password',
        'charset' => 'utf8mb4',
        // 'path' => __DIR__ . '/../data/local.sqlite', // только для sqlite
    ],
    'app' => [
        'name' => 'Travel CRM',
        'base_url' => '',             // '/crm' если в подпапке, иначе ''
        'timezone' => 'Asia/Bishkek',
        'session_name' => 'tc_session',

        // Токен для setup.php. Нужен, чтобы очистить базу / пересоздать владельца,
        // когда пользователи уже существуют. Поставьте длинную случайную строку.
        // Пустая строка = сброс разрешён ТОЛЬКО когда в базе ещё нет пользователей.
        'admin_token' => '',
    ],
];
