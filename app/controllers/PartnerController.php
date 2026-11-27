<?php

class PartnerController
{
    public function index(): void
    {
        Auth::requireUser();
        $partners = Database::fetchAll(
            'SELECT p.*,
              (SELECT COALESCE(SUM(cost_price),0) FROM sales s WHERE s.partner_id=p.id) AS cost,
              (SELECT COALESCE(SUM(amount),0) FROM partner_payments pp WHERE pp.partner_id=p.id) AS paid
             FROM partners p ORDER BY p.name'
        );
        view('partners/index', compact('partners'));
    }

    public function create(): void
    {
        Auth::requireUser();
        view('partners/form', [
            'currencies' => Database::fetchAll('SELECT code, name FROM currencies WHERE active=1'),
            'error' => flash('error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireUser();
        verify_csrf();
        $name = post('name');
        if ($name === '') {
            flash('error', 'Введите название');
            redirect('/partners/new');
        }
        $id = Database::insert(
            'INSERT INTO partners (name, contact_person, phone, email, currency, terms, schedule_type, schedule_value)
             VALUES (?,?,?,?,?,?,?,?)',
            [
                $name, post('contact_person') ?: null, post('phone') ?: null, post('email') ?: null,
                post('currency') ?: 'USD', post('terms') ?: null,
                post('schedule_type') ?: 'on_booking', post('schedule_value') ?: null,
            ]
        );
        redirect('/partners/' . $id);
    }

    public function show(string $id): void
    {
        Auth::requireUser();
        $partner = Database::fetch('SELECT * FROM partners WHERE id=?', [$id]);
        if (!$partner) {
            http_response_code(404);
            echo 'Партнёр не найден';
            return;
        }
        $sales = Database::fetchAll(
            'SELECT s.*, c.first_name, c.last_name FROM sales s JOIN clients c ON c.id=s.client_id
             WHERE s.partner_id=? ORDER BY s.sale_date DESC',
            [$id]
        );
        $payments = Database::fetchAll(
            'SELECT pp.*, u.full_name AS paid_by_name FROM partner_payments pp
             JOIN users u ON u.id=pp.paid_by_id WHERE pp.partner_id=? ORDER BY pp.paid_at DESC',
            [$id]
        );
        $cost = 0; $paid = 0;
        foreach ($sales as $s) {
            $cost += to_num($s['cost_price']);
        }
        foreach ($payments as $p) {
            $paid += to_num($p['amount']);
        }
        view('partners/show', [
            'partner' => $partner,
            'sales' => $sales,
            'payments' => $payments,
            'cost' => $cost,
            'paid' => $paid,
            'remaining' => round($cost - $paid, 2),
        ]);
    }

    public function addPayment(string $id): void
    {
        $user = Auth::requireUser();
        verify_csrf();
        $amount = parse_number(post('amount'));
        $partner = Database::fetch('SELECT * FROM partners WHERE id=?', [$id]);
        if (!$partner || $amount <= 0) {
            flash('error', 'Проверьте сумму');
            redirect('/partners/' . $id);
        }
        Database::insert(
            'INSERT INTO partner_payments (partner_id, amount, currency, method, paid_at, comment, paid_by_id)
             VALUES (?,?,?,?,?,?,?)',
            [
                $id, $amount, $partner['currency'], post('method') ?: 'bank_transfer',
                (post('paid_at') ?: date('Y-m-d')) . ' ' . date('H:i:s'),
                post('comment') ?: null, $user['id'],
            ]
        );
        redirect('/partners/' . $id);
    }
}
