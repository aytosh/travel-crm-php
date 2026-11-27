<?php

class SaleController
{
    public function index(): void
    {
        Auth::requireUser();
        $sales = Database::fetchAll(
            'SELECT s.*, c.first_name, c.last_name, u.full_name AS seller_name, p.name AS partner_name,
              (SELECT COALESCE(SUM(amount),0) FROM payments pay WHERE pay.sale_id=s.id) AS paid
             FROM sales s
             JOIN clients c ON c.id=s.client_id
             JOIN users u ON u.id=s.seller_id
             LEFT JOIN partners p ON p.id=s.partner_id
             ORDER BY s.sale_date DESC'
        );
        view('sales/index', compact('sales'));
    }

    public function create(): void
    {
        $user = Auth::requireUser();
        view('sales/form', [
            'clients' => Database::fetchAll('SELECT id, first_name, last_name, phone FROM clients ORDER BY first_name'),
            'partners' => Database::fetchAll('SELECT id, name FROM partners ORDER BY name'),
            'employees' => Database::fetchAll('SELECT id, full_name FROM users WHERE active=1 ORDER BY full_name'),
            'currencies' => Database::fetchAll('SELECT code, name FROM currencies WHERE active=1'),
            'base' => Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD',
            'isOwner' => Auth::isOwner($user),
            'user' => $user,
            'defaultClientId' => get('client_id'),
            'error' => flash('error'),
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireUser();
        verify_csrf();

        $clientId = post('client_id');
        $country = post('country');
        $tourName = post('tour_name');
        $sell = parse_number(post('sell_price'));
        $cost = parse_number(post('cost_price'));
        if ($clientId === '' || $tourName === '' || $country === '' || $sell <= 0) {
            flash('error', 'Заполните клиента, страну, тур и стоимость');
            redirect('/sales/new');
        }

        $saleDate = post('sale_date') ?: date('Y-m-d');
        $tripDate = post('trip_date') ?: null;
        $currency = post('currency') ?: 'USD';
        $rate = parse_number(post('rate_to_base')) ?: 1;
        $partnerId = post('partner_id') ?: null;
        $sellerId = Auth::isOwner($user) && post('seller_id') ? post('seller_id') : $user['id'];
        $tourists = max(1, (int) post('tourists_count', '1'));

        $partnerDue = null;
        if ($partnerId) {
            $partner = Database::fetch('SELECT schedule_type, schedule_value FROM partners WHERE id=?', [$partnerId]);
            if ($partner) {
                $partnerDue = $this->dueDate($partner['schedule_type'], $partner['schedule_value'], $saleDate, $tripDate);
            }
        }

        $id = Database::insert(
            'INSERT INTO sales (client_id, country, tour_name, sale_date, trip_date, tourists_count, sell_price, cost_price, currency, rate_to_base, partner_id, seller_id, partner_due_date, comment)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $clientId, $country, $tourName, $saleDate . ' 12:00:00', $tripDate, $tourists,
                $sell, $cost, $currency, $rate, $partnerId, $sellerId, $partnerDue, post('comment') ?: null,
            ]
        );
        Database::exec(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id) VALUES (?,?,?,?)',
            [$user['id'], 'create', 'Sale', $id]
        );
        redirect('/sales/' . $id);
    }

    public function show(string $id): void
    {
        $user = Auth::requireUser();
        $sale = Database::fetch(
            'SELECT s.*, c.first_name, c.last_name, c.phone, c.id AS client_id,
              u.full_name AS seller_name, p.name AS partner_name, p.id AS partner_id_val
             FROM sales s
             JOIN clients c ON c.id=s.client_id
             JOIN users u ON u.id=s.seller_id
             LEFT JOIN partners p ON p.id=s.partner_id
             WHERE s.id=?',
            [$id]
        );
        if (!$sale) {
            http_response_code(404);
            echo 'Продажа не найдена';
            return;
        }
        $payments = Database::fetchAll(
            'SELECT p.*, u.full_name AS receiver_name FROM payments p
             JOIN users u ON u.id=p.received_by_id WHERE p.sale_id=? ORDER BY p.paid_at ASC',
            [$id]
        );
        $paid = 0.0;
        foreach ($payments as $p) {
            $paid += to_num($p['amount']);
        }
        $remaining = to_num($sale['sell_price']) - $paid;
        $profit = to_num($sale['sell_price']) - to_num($sale['cost_price']);
        $employees = Auth::isOwner($user)
            ? Database::fetchAll('SELECT id, full_name FROM users WHERE active=1 ORDER BY full_name')
            : [];
        view('sales/show', compact('sale', 'payments', 'paid', 'remaining', 'profit', 'employees', 'user'));
    }

    private function dueDate(string $type, ?string $value, string $saleDate, ?string $tripDate): ?string
    {
        switch ($type) {
            case 'on_booking':
                return $saleDate;
            case 'days_before_trip':
                if (!$tripDate) return null;
                return date('Y-m-d', strtotime($tripDate . ' -' . ((int)$value) . ' days'));
            case 'weekly':
                return date('Y-m-d', strtotime($saleDate . ' +7 days'));
            case 'monthly':
                return date('Y-m-01', strtotime($saleDate . ' +1 month'));
            case 'custom_date':
                return $value ?: null;
            default:
                return null;
        }
    }
}
