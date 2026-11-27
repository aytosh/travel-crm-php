<?php

class PaymentController
{
    public function index(): void
    {
        Auth::requireUser();
        $payments = Database::fetchAll(
            'SELECT p.*, c.first_name, c.last_name, c.id AS client_id,
              s.tour_name, s.id AS sale_id_val, u.full_name AS receiver_name
             FROM payments p
             JOIN clients c ON c.id=p.client_id
             LEFT JOIN sales s ON s.id=p.sale_id
             JOIN users u ON u.id=p.received_by_id
             ORDER BY p.paid_at DESC LIMIT 300'
        );
        view('payments/index', compact('payments'));
    }

    public function store(string $saleId): void
    {
        $user = Auth::requireUser();
        verify_csrf();

        $amount = parse_number(post('amount'));
        if ($amount <= 0) {
            flash('error', 'Сумма должна быть больше 0');
            redirect('/sales/' . $saleId);
        }

        $sale = Database::fetch('SELECT id, client_id, currency, rate_to_base FROM sales WHERE id=?', [$saleId]);
        if (!$sale) {
            flash('error', 'Продажа не найдена');
            redirect('/sales');
        }

        $receivedBy = Auth::isOwner($user) && post('received_by_id')
            ? post('received_by_id')
            : $user['id'];
        $paidAt = (post('paid_at') ?: date('Y-m-d')) . ' ' . date('H:i:s');

        Database::insert(
            'INSERT INTO payments (client_id, sale_id, amount, currency, rate_to_base, method, received_by_id, paid_at, comment)
             VALUES (?,?,?,?,?,?,?,?,?)',
            [
                $sale['client_id'], $sale['id'], $amount, $sale['currency'], $sale['rate_to_base'],
                post('method') ?: 'cash', $receivedBy, $paidAt, post('comment') ?: null,
            ]
        );
        Database::exec(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, details) VALUES (?,?,?,?,?)',
            [$user['id'], 'create', 'Payment', $saleId, json_encode(['amount' => $amount], JSON_UNESCAPED_UNICODE)]
        );
        redirect('/sales/' . $saleId);
    }
}
