<?php
/**
 * Одноразовый установщик для shared-хостинга.
 * 1) Заполните config/config.php
 * 2) Откройте /install.php в браузере
 * 3) После успеха УДАЛИТЕ этот файл
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/helpers.php';

header('Content-Type: text/html; charset=utf-8');

$done = false;
$error = null;
$messages = [];

try {
    $host = config('db.host');
    $port = config('db.port', 3306);
    $name = config('db.name');
    $user = config('db.user');
    $pass = config('db.pass');
    $charset = config('db.charset', 'utf8mb4');

    // Connect without DB first (create DB if possible)
    $pdo = new PDO("mysql:host={$host};port={$port};charset={$charset}", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$name}`");
    $messages[] = "База `{$name}` готова.";

    $schema = file_get_contents(dirname(__DIR__) . '/sql/schema.sql');
    $pdo->exec($schema);
    $messages[] = 'Таблицы созданы.';

    // Currencies & settings
    $pdo->exec("INSERT INTO currencies (code, name, symbol, is_base, active) VALUES
      ('USD','Доллар США','$',1,1),
      ('VND','Вьетнамский донг','₫',0,1),
      ('EUR','Евро','€',0,1)
      ON DUPLICATE KEY UPDATE name=VALUES(name)");
    $pdo->exec("INSERT INTO settings (`key`,`value`) VALUES
      ('baseCurrency','USD'),
      ('agencyName','Туристическое агентство')
      ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");

    $ownerHash = password_hash('owner123', PASSWORD_BCRYPT);
    $managerHash = password_hash('manager123', PASSWORD_BCRYPT);

    $st = $pdo->prepare("INSERT INTO users (login, password_hash, full_name, role, active)
      VALUES (?, ?, ?, ?, 1)
      ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), full_name=VALUES(full_name), role=VALUES(role), active=1");
    $st->execute(['owner', $ownerHash, 'Владелец', 'owner']);
    $st->execute(['manager', $managerHash, 'Менеджер Иван', 'employee']);
    $messages[] = 'Пользователи: owner / owner123 , manager / manager123';

    // Demo data if empty
    $cnt = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    if ($cnt === 0) {
        $ownerId = (int) $pdo->query("SELECT id FROM users WHERE login='owner'")->fetchColumn();
        $managerId = (int) $pdo->query("SELECT id FROM users WHERE login='manager'")->fetchColumn();

        $pdo->prepare('INSERT INTO partners (name, contact_person, phone, email, currency, schedule_type, terms)
          VALUES (?,?,?,?,?,?,?)')->execute([
            'Sunrise Tours', 'Нгуен Ван', '+84 90 123 4567', 'sales@sunrise.example',
            'USD', 'after_client_payment', 'Оплата после получения денег от клиента',
        ]);
        $partnerId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO clients (first_name, last_name, phone, email, manager_id) VALUES (?,?,?,?,?)')
            ->execute(['Алексей', 'Смирнов', '+7 900 111 22 33', 'alex@example.com', $managerId]);
        $c1 = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO clients (first_name, last_name, phone, manager_id) VALUES (?,?,?,?)')
            ->execute(['Мария', 'Иванова', '+7 900 444 55 66', $managerId]);
        $c2 = (int) $pdo->lastInsertId();

        $now = date('Y-m-d H:i:s');
        $trip = date('Y-m-d', strtotime('+30 days'));

        $pdo->prepare('INSERT INTO sales (client_id, country, tour_name, sale_date, trip_date, tourists_count, sell_price, cost_price, currency, partner_id, seller_id, partner_due_date, comment)
          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
            $c1, 'Вьетнам', 'Нячанг 7 ночей', $now, $trip, 2, 1000, 750, 'USD', $partnerId, $managerId, $trip, 'Отель 4*, завтраки',
        ]);
        $sale1 = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO payments (client_id, sale_id, amount, currency, method, received_by_id, paid_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$c1, $sale1, 400, 'USD', 'cash', $managerId, $now]);
        $pdo->prepare('INSERT INTO payments (client_id, sale_id, amount, currency, method, received_by_id, paid_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$c1, $sale1, 200, 'USD', 'card', $ownerId, $now]);

        $pdo->prepare('INSERT INTO sales (client_id, country, tour_name, sale_date, trip_date, tourists_count, sell_price, cost_price, currency, seller_id)
          VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([
            $c2, 'Таиланд', 'Пхукет 5 ночей', $now, $trip, 1, 600, 480, 'USD', $ownerId,
        ]);

        $pdo->prepare('INSERT INTO expenses (category, amount, currency, `date`, comment, created_by_id) VALUES (?,?,?,?,?,?)')
            ->execute(['rent', 300, 'USD', date('Y-m-d'), 'Аренда офиса', $ownerId]);

        $messages[] = 'Демо-данные добавлены.';
    }

    $done = true;
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Установка Travel CRM</title>
  <style>
    body{font-family:system-ui,sans-serif;background:#f5f5f4;color:#1c1917;padding:32px}
    .box{max-width:560px;margin:0 auto;background:#fff;border:1px solid #d8d8d3;border-radius:6px;padding:24px}
    .ok{color:#1f7a45}.err{color:#b42318} ul{padding-left:18px}
  </style>
</head>
<body>
  <div class="box">
    <h1>Установка Travel CRM</h1>
    <?php if ($error): ?>
      <p class="err"><strong>Ошибка:</strong> <?= htmlspecialchars($error) ?></p>
      <p>Проверьте <code>config/config.php</code> (хост, имя БД, логин, пароль MySQL).</p>
    <?php elseif ($done): ?>
      <p class="ok"><strong>Готово.</strong></p>
      <ul><?php foreach ($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul>
      <p><a href="index.php">Перейти ко входу</a></p>
      <p class="err">Обязательно удалите файл <code>public/install.php</code> с сервера.</p>
    <?php endif; ?>
  </div>
</body>
</html>
