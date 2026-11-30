<?php
/**
 * Прод-установщик / сброс Travel CRM.
 *
 * Что умеет:
 *   - создать таблицы (если их ещё нет);
 *   - по желанию полностью очистить базу;
 *   - создать владельца (owner) с вашим логином и паролем;
 *   - по желанию добавить демо-данные.
 *
 * Доступ:
 *   - пока в базе НЕТ пользователей — открыт свободно (первый запуск);
 *   - как только owner создан — нужен admin_token из config.php.
 *
 * После настройки удалите этот файл с сервера.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
require_once $root . '/app/helpers.php';
require_once $root . '/app/Database.php';

header('Content-Type: text/html; charset=utf-8');

$messages = [];
$error = null;
$done = false;

$adminToken = (string) config('app.admin_token', '');
$driver = (string) config('db.driver', 'mysql');

/** Список таблиц (порядок — от дочерних к родительским, важно для sqlite). */
$tables = [
    'audit_logs', 'partner_payments', 'payments', 'tickets',
    'sales', 'expenses', 'clients', 'partners', 'settings', 'currencies', 'users',
];

/** Подключение к БД и проверка состояния. */
$dbOk = false;
$dbError = null;
$usersTableExists = false;
$userCount = 0;
try {
    $pdo = Database::pdo();
    $dbOk = true;
    try {
        $userCount = (int) Database::fetch('SELECT COUNT(*) AS c FROM users')['c'];
        $usersTableExists = true;
    } catch (Throwable $e) {
        $usersTableExists = false; // таблиц ещё нет — свежая установка
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$isFresh = !$usersTableExists || $userCount === 0;
$tokenRequired = !$isFresh;

function schemaFile(string $root, string $driver): string
{
    return $driver === 'sqlite'
        ? $root . '/sql/schema.sqlite.sql'
        : $root . '/sql/schema.sql';
}

function ensureSchema(string $root, string $driver): void
{
    $pdo = Database::pdo();
    $file = schemaFile($root, $driver);
    if (!is_file($file)) {
        throw new RuntimeException('Не найден файл схемы: ' . $file);
    }
    $sql = file_get_contents($file);
    if ($driver === 'sqlite') {
        $pdo->exec($sql);
    } else {
        // MySQL PDO выполняет мультизапрос за один exec
        $pdo->exec($sql);
    }
}

function wipeAll(array $tables, string $driver): void
{
    $pdo = Database::pdo();
    if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = OFF');
        foreach ($tables as $t) {
            $pdo->exec("DELETE FROM {$t}");
        }
        try { $pdo->exec("DELETE FROM sqlite_sequence"); } catch (Throwable $e) {}
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) {
            $pdo->exec("TRUNCATE TABLE {$t}");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}

function seedBase(): void
{
    // Валюты
    $have = [];
    foreach (Database::fetchAll('SELECT code FROM currencies') as $r) {
        $have[$r['code']] = true;
    }
    $cur = [
        ['USD', 'Доллар США', '$', 1, 1],
        ['VND', 'Вьетнамский донг', '₫', 0, 1],
        ['EUR', 'Евро', '€', 0, 1],
    ];
    foreach ($cur as $c) {
        if (!isset($have[$c[0]])) {
            Database::insert(
                'INSERT INTO currencies (code, name, symbol, is_base, active) VALUES (?,?,?,?,?)',
                $c
            );
        }
    }
    // Настройки
    $settings = ['baseCurrency' => 'USD', 'agencyName' => 'Туристическое агентство'];
    foreach ($settings as $k => $v) {
        $exists = Database::fetch('SELECT 1 AS x FROM settings WHERE setting_key = ?', [$k]);
        if (!$exists) {
            Database::insert('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)', [$k, $v]);
        }
    }
}

function createOwner(string $login, string $password, string $fullName): void
{
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $existing = Database::fetch('SELECT id FROM users WHERE login = ?', [$login]);
    if ($existing) {
        Database::exec(
            'UPDATE users SET password_hash = ?, full_name = ?, role = ?, active = 1 WHERE id = ?',
            [$hash, $fullName, 'owner', $existing['id']]
        );
    } else {
        Database::insert(
            'INSERT INTO users (login, password_hash, full_name, role, active) VALUES (?,?,?,?,1)',
            [$login, $hash, $fullName, 'owner']
        );
    }
}

// ---------- Обработка POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbOk) {
    try {
        $token = (string) ($_POST['admin_token'] ?? '');
        $login = trim((string) ($_POST['login'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? '')) ?: 'Владелец';
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');
        $wipe = isset($_POST['wipe']);
        $demo = isset($_POST['demo']);

        // Проверка доступа
        // Если не свежая установка — нужен корректный admin_token.
        if ($tokenRequired) {
            if ($adminToken === '') {
                throw new RuntimeException(
                    'В базе уже есть пользователи. Чтобы очистить/пересоздать владельца, ' .
                    'задайте app.admin_token в config.php и укажите его в форме.'
                );
            }
            if (!hash_equals($adminToken, $token)) {
                throw new RuntimeException('Неверный admin_token.');
            }
        }

        if ($login === '') {
            throw new RuntimeException('Укажите логин владельца.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Пароль должен быть не короче 6 символов.');
        }
        if ($password !== $password2) {
            throw new RuntimeException('Пароли не совпадают.');
        }

        ensureSchema($root, $driver);
        $messages[] = 'Схема таблиц проверена.';

        if ($wipe) {
            wipeAll($tables, $driver);
            $messages[] = 'База очищена (все записи удалены).';
        }

        seedBase();
        $messages[] = 'Базовые валюты и настройки готовы.';

        createOwner($login, $password, $fullName);
        $messages[] = "Владелец создан: логин «{$login}».";

        if ($demo) {
            seedDemo();
            $messages[] = 'Демо-данные добавлены.';
        }

        $done = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

/** Небольшой демонабор для теста (по желанию). */
function seedDemo(): void
{
    $ownerId = (int) (Database::fetch("SELECT id FROM users WHERE role='owner' ORDER BY id LIMIT 1")['id'] ?? 0);
    if (!$ownerId) return;

    $now = date('Y-m-d H:i:s');
    $trip = date('Y-m-d', strtotime('+30 days'));

    $partnerId = (int) Database::insert(
        'INSERT INTO partners (name, contact_person, phone, email, currency, schedule_type, terms) VALUES (?,?,?,?,?,?,?)',
        ['Sunrise Tours', 'Нгуен Ван', '+84 90 123 4567', 'sales@sunrise.example', 'USD', 'after_client_payment', 'Оплата после получения денег от клиента']
    );
    $c1 = (int) Database::insert(
        'INSERT INTO clients (first_name, last_name, phone, email, manager_id) VALUES (?,?,?,?,?)',
        ['Алексей', 'Смирнов', '+7 900 111 22 33', 'alex@example.com', $ownerId]
    );
    $sale1 = (int) Database::insert(
        'INSERT INTO sales (client_id, country, tour_name, sale_date, trip_date, tourists_count, sell_price, cost_price, currency, partner_id, seller_id, partner_due_date, comment) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$c1, 'Вьетнам', 'Нячанг 7 ночей', $now, $trip, 2, 1000, 750, 'USD', $partnerId, $ownerId, $trip, 'Отель 4*, завтраки']
    );
    Database::insert(
        'INSERT INTO payments (client_id, sale_id, amount, currency, method, received_by_id, paid_at) VALUES (?,?,?,?,?,?,?)',
        [$c1, $sale1, 400, 'USD', 'cash', $ownerId, $now]
    );
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Настройка Travel CRM</title>
  <style>
    *{box-sizing:border-box}
    body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f4f3;color:#1c1c1a;margin:0;padding:32px}
    .box{max-width:560px;margin:0 auto;background:#fff;border:1px solid #d9d9d4;border-radius:8px;padding:28px}
    h1{font-size:20px;margin:0 0 4px}
    p.sub{color:#6b6b66;margin:0 0 20px;font-size:14px}
    label{display:block;font-size:13px;font-weight:600;margin:14px 0 4px}
    input[type=text],input[type=password]{width:100%;padding:9px 11px;border:1px solid #c9c9c3;border-radius:6px;font-size:14px}
    .check{display:flex;align-items:center;gap:8px;margin-top:14px;font-size:14px;font-weight:500}
    .check input{width:auto}
    button{margin-top:22px;width:100%;padding:11px;background:#1d4f7c;color:#fff;border:0;border-radius:6px;font-size:15px;font-weight:600;cursor:pointer}
    button:hover{background:#184166}
    .ok{color:#1f7a45}.err{color:#b42318}
    .msg{background:#f0f7f1;border:1px solid #bfe3c7;border-radius:6px;padding:12px 14px;margin-bottom:16px}
    .msg.e{background:#fdf0ef;border-color:#f2c2bd}
    ul{margin:8px 0 0;padding-left:18px}
    .hint{font-size:12px;color:#8a8a84;margin-top:4px}
    code{background:#eee;padding:1px 5px;border-radius:4px;font-size:13px}
    .warn{background:#fff8e6;border:1px solid #f0dca0;border-radius:6px;padding:12px 14px;font-size:13px;color:#7a5c00;margin-bottom:18px}
  </style>
</head>
<body>
  <div class="box">
    <h1>Настройка Travel CRM</h1>
    <p class="sub">Драйвер БД: <code><?= htmlspecialchars($driver) ?></code></p>

    <?php if ($dbError): ?>
      <div class="msg e"><strong>Нет соединения с БД:</strong><br><?= htmlspecialchars($dbError) ?><br><br>Проверьте <code>config/config.php</code>.</div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="msg e"><strong>Ошибка:</strong> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($done): ?>
      <div class="msg">
        <strong class="ok">Готово!</strong>
        <ul><?php foreach ($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul>
      </div>
      <p><a href="index.php">→ Перейти ко входу</a></p>
      <div class="warn"><strong>Важно:</strong> удалите файл <code>setup.php</code> с сервера.</div>
    <?php elseif ($dbOk): ?>
      <?php if ($tokenRequired): ?>
        <div class="warn">В базе уже есть пользователи (<?= (int) $userCount ?>). Для очистки/пересоздания нужен <code>admin_token</code> из <code>config.php</code>.</div>
      <?php else: ?>
        <div class="warn">Первый запуск: пользователей ещё нет, токен не требуется.</div>
      <?php endif; ?>

      <form method="post">
        <?php if ($tokenRequired): ?>
          <label>admin_token</label>
          <input type="password" name="admin_token" autocomplete="off" required>
          <div class="hint">Значение <code>app.admin_token</code> из config.php</div>
        <?php endif; ?>

        <label>Логин владельца</label>
        <input type="text" name="login" value="owner" autocomplete="off" required>

        <label>Имя владельца</label>
        <input type="text" name="full_name" value="Владелец" autocomplete="off">

        <label>Пароль</label>
        <input type="password" name="password" autocomplete="new-password" required>
        <div class="hint">Минимум 6 символов</div>

        <label>Повторите пароль</label>
        <input type="password" name="password2" autocomplete="new-password" required>

        <label class="check"><input type="checkbox" name="wipe" value="1"> Полностью очистить базу перед созданием</label>
        <label class="check"><input type="checkbox" name="demo" value="1"> Добавить демо-данные (для теста)</label>

        <button type="submit">Выполнить</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
