<?php

class FinanceController
{
    public function index(): void
    {
        Auth::requireOwner();
        $base = Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD';
        $sales = Database::fetchAll('SELECT sell_price, cost_price, rate_to_base, partner_id FROM sales WHERE status="active"');
        $payments = Database::fetchAll('SELECT amount, rate_to_base FROM payments');
        $pp = Database::fetchAll('SELECT amount, rate_to_base FROM partner_payments');
        $expenses = Database::fetchAll('SELECT amount, rate_to_base FROM expenses');

        $totalSell = $totalReceived = $partnerCost = $partnerPaid = $totalCost = $opExp = 0.0;
        foreach ($sales as $s) {
            $r = to_num($s['rate_to_base'] ?: 1);
            $totalSell += to_num($s['sell_price']) * $r;
            $totalCost += to_num($s['cost_price']) * $r;
            if ($s['partner_id']) {
                $partnerCost += to_num($s['cost_price']) * $r;
            }
        }
        foreach ($payments as $p) {
            $totalReceived += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
        }
        foreach ($pp as $p) {
            $partnerPaid += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
        }
        foreach ($expenses as $e) {
            $opExp += to_num($e['amount']) * to_num($e['rate_to_base'] ?: 1);
        }
        $gross = $totalSell - $totalCost;
        $net = $gross - $opExp;

        view('finance/index', [
            'base' => $base,
            'rows' => [
                ['Общая стоимость продаж', money($totalSell, $base), null],
                ['Реально получено денег', money($totalReceived, $base), 'success'],
                ['Долги клиентов', money(max(0, $totalSell - $totalReceived), $base), 'danger'],
                ['Долги партнёрам', money(max(0, $partnerCost - $partnerPaid), $base), 'warning'],
                ['Валовая прибыль', money($gross, $base), null],
                ['Операционные расходы', money($opExp, $base), 'danger'],
                ['Чистая прибыль', money($net, $base), 'success'],
            ],
        ]);
    }
}
