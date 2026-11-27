<?php

class DebtController
{
    public function clients(): void
    {
        Auth::requireUser();
        $rows = Database::fetchAll(
            'SELECT s.*, c.first_name, c.last_name, c.phone, c.id AS client_id,
              (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.sale_id=s.id) AS paid
             FROM sales s JOIN clients c ON c.id=s.client_id
             WHERE s.status="active" ORDER BY s.trip_date ASC'
        );
        $debts = [];
        $total = 0;
        foreach ($rows as $s) {
            $rem = to_num($s['sell_price']) - to_num($s['paid']);
            if ($rem > 0) {
                $s['remaining'] = $rem;
                $debts[] = $s;
                $total += $rem;
            }
        }
        view('debts/clients', compact('debts', 'total'));
    }

    public function partners(): void
    {
        Auth::requireUser();
        $partners = Database::fetchAll(
            'SELECT p.*,
              (SELECT COALESCE(SUM(cost_price),0) FROM sales s WHERE s.partner_id=p.id) AS cost,
              (SELECT COALESCE(SUM(amount),0) FROM partner_payments pp WHERE pp.partner_id=p.id) AS paid
             FROM partners p ORDER BY p.name'
        );
        $rows = [];
        $total = 0;
        foreach ($partners as $p) {
            $rem = to_num($p['cost']) - to_num($p['paid']);
            if (to_num($p['cost']) > 0 || to_num($p['paid']) > 0) {
                $p['remaining'] = $rem;
                $rows[] = $p;
                if ($rem > 0) {
                    $total += $rem;
                }
            }
        }
        view('debts/partners', ['rows' => $rows, 'total' => $total]);
    }
}
