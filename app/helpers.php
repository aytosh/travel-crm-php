<?php

function config(string $key = null, $default = null)
{
    static $cfg;
    if ($cfg === null) {
        $candidates = [
            dirname(__DIR__) . '/config/config.php',
            '/var/www/config/config.php',
            dirname(__DIR__) . '/config/config.example.php',
            '/var/www/config/config.example.php',
        ];
        $path = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $path = $candidate;
                break;
            }
        }
        if ($path === null) {
            throw new RuntimeException('config.php not found');
        }
        $cfg = require $path;
    }
    if ($key === null) {
        return $cfg;
    }
    $parts = explode('.', $key);
    $v = $cfg;
    foreach ($parts as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) {
            return $default;
        }
        $v = $v[$p];
    }
    return $v;
}

function base_path(string $path = ''): string
{
    // helpers.php lives in /app, so project root is one level up
    // (local: .../travel-crm-php, docker: /var/www)
    return rtrim(dirname(__DIR__), '/\\') . ($path ? DIRECTORY_SEPARATOR . ltrim($path, '/\\') : '');
}

function url(string $path = ''): string
{
    $base = rtrim((string) config('app.base_url', ''), '/');
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount, string $currency = 'USD'): string
{
    $currency = $currency !== '' ? $currency : 'USD';
    $n = (float) $amount;
    $noDec = in_array($currency, ['VND', 'JPY', 'KRW'], true);
    $formatted = number_format($n, $noDec ? 0 : 2, ',', ' ');
    $symbols = ['USD' => '$', 'EUR' => '€', 'VND' => '₫'];
    $sym = $symbols[$currency] ?? $currency;
    return $formatted . ' ' . $sym;
}

function setting(string $key, string $default = ''): string
{
    $row = Database::fetch(
        'SELECT setting_value AS value FROM settings WHERE setting_key = ?',
        [$key]
    );
    $v = trim((string) ($row['value'] ?? ''));
    return $v !== '' ? $v : $default;
}

function to_num($v): float
{
    return round((float) $v, 2);
}

function format_date(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $t = strtotime($dt);
    return $t ? date('d.m.Y', $t) : '—';
}

function format_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $t = strtotime($dt);
    return $t ? date('d.m.Y H:i', $t) : '—';
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }
    $v = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $v;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!$token || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
        http_response_code(419);
        exit('Неверный CSRF-токен. Обновите страницу.');
    }
}

function post(string $key, $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function get(string $key, $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function parse_number($v): float
{
    $s = str_replace([' ', ','], ['', '.'], (string) $v);
    return (float) $s;
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $user = Auth::user();
    $appName = config('app.name', 'Travel CRM');
    $contentView = base_path('app/views/' . $name . '.php');
    if (!is_file($contentView)) {
        http_response_code(500);
        echo 'View not found: ' . e($name);
        return;
    }
    require base_path('app/views/layouts/main.php');
}

function view_auth(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $appName = config('app.name', 'Travel CRM');
    require base_path('app/views/' . $name . '.php');
}

function nav_items(?array $user): array
{
    $all = [
        ['/', 'Главная', 'home', false],
        ['/sales', 'Продажи', 'cart', false],
        ['/clients', 'Клиенты', 'users', false],
        ['/payments', 'Платежи', 'cash', false],
        ['/partners', 'Партнёры', 'handshake', false],
        ['/tickets', 'Авиабилеты', 'plane', false],
        ['/debts/clients', 'Долги клиентов', 'debt', false],
        ['/debts/partners', 'Долги партнёрам', 'debt', false],
        ['/finance', 'Финансы', 'chart', true],
        ['/expenses', 'Расходы', 'minus', true],
        ['/calendar', 'Календарь', 'calendar', false],
        ['/staff', 'Сотрудники', 'badge', true],
        ['/reports', 'Отчёты', 'report', true],
        ['/settings', 'Настройки', 'gear', true],
    ];
    $isOwner = ($user['role'] ?? '') === 'owner';
    $out = [];
    foreach ($all as [$href, $label, $icon, $ownerOnly]) {
        if ($ownerOnly && !$isOwner) {
            continue;
        }
        $out[] = compact('href', 'label', 'icon');
    }
    return $out;
}

const PAYMENT_METHODS = [
    'cash' => 'Наличные',
    'bank_transfer' => 'Банковский перевод',
    'card' => 'Карта',
    'qr' => 'QR-платёж',
];

const EXPENSE_CATEGORIES = [
    'rent' => 'Аренда',
    'salary' => 'Зарплаты',
    'ads' => 'Реклама',
    'internet' => 'Интернет',
    'bank_fee' => 'Банковские комиссии',
    'office' => 'Офисные расходы',
    'other' => 'Другое',
];

const PARTNER_SCHEDULES = [
    'on_booking' => 'В день бронирования',
    'days_before_trip' => 'За N дней до поездки',
    'after_client_payment' => 'После оплаты клиентом',
    'weekly' => 'Еженедельно',
    'semimonthly' => 'Два раза в месяц',
    'monthly' => 'Ежемесячно',
    'custom_date' => 'Индивидуальная дата',
];
