<?php

// Shared hosting (public/ рядом с app/) или Docker (/var/www/html + /var/www/app)
$bootstrap = dirname(__DIR__) . '/app/bootstrap.php';
if (!is_file($bootstrap)) {
    $bootstrap = '/var/www/app/bootstrap.php';
}
require_once $bootstrap;

$router = new Router();

// Auth
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// App
$router->get('/', [DashboardController::class, 'index']);

$router->get('/clients', [ClientController::class, 'index']);
$router->get('/clients/new', [ClientController::class, 'create']);
$router->post('/clients/new', [ClientController::class, 'store']);
$router->get('/clients/{id}', [ClientController::class, 'show']);
$router->get('/clients/{id}/edit', [ClientController::class, 'edit']);
$router->post('/clients/{id}/edit', [ClientController::class, 'update']);

$router->get('/sales', [SaleController::class, 'index']);
$router->get('/sales/new', [SaleController::class, 'create']);
$router->post('/sales/new', [SaleController::class, 'store']);
$router->get('/sales/{id}', [SaleController::class, 'show']);
$router->post('/sales/{id}/payments', [PaymentController::class, 'store']);

$router->get('/payments', [PaymentController::class, 'index']);

$router->get('/partners', [PartnerController::class, 'index']);
$router->get('/partners/new', [PartnerController::class, 'create']);
$router->post('/partners/new', [PartnerController::class, 'store']);
$router->get('/partners/{id}', [PartnerController::class, 'show']);
$router->post('/partners/{id}/payments', [PartnerController::class, 'addPayment']);

$router->get('/debts/clients', [DebtController::class, 'clients']);
$router->get('/debts/partners', [DebtController::class, 'partners']);

$router->get('/finance', [FinanceController::class, 'index']);

$router->get('/expenses', [ExpenseController::class, 'index']);
$router->post('/expenses', [ExpenseController::class, 'store']);

$router->get('/staff', [StaffController::class, 'index']);
$router->post('/staff', [StaffController::class, 'store']);
$router->post('/staff/toggle', [StaffController::class, 'toggle']);
$router->post('/staff/password', [StaffController::class, 'resetPassword']);

$router->get('/reports', [ReportController::class, 'index']);

$router->get('/settings', [SettingsController::class, 'index']);
$router->post('/settings', [SettingsController::class, 'save']);

$router->get('/tickets', [PlaceholderController::class, 'tickets']);
$router->get('/calendar', [PlaceholderController::class, 'calendar']);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$router->dispatch($method, $uri);
