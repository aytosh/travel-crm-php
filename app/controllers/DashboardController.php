<?php

class DashboardController
{
    public function index(): void
    {
        $user = Auth::requireUser();
        $period = get('period', 'today');
        [$from, $to] = $this->range($period, get('from'), get('to'));

        $base = Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD';

        $sales = Database::fetchAll(
            'SELECT sell_price, cost_price, rate_to_base, tourists_count FROM sales WHERE sale_date BETWEEN ? AND ?',
            [$from, $to]
        );
        $payments = Database::fetchAll(
            'SELECT amount, rate_to_base, sale_id, paid_at FROM payments WHERE paid_at BETWEEN ? AND ?',
            [$from, $to]
        );
        $newClients = (int) Database::fetch(
            'SELECT COUNT(*) AS c FROM clients WHERE created_at BETWEEN ? AND ?',
            [$from, $to]
        )['c'];
        $expenses = Database::fetchAll(
            'SELECT amount, rate_to_base FROM expenses WHERE `date` BETWEEN ? AND ?',
            [substr($from, 0, 10), substr($to, 0, 10)]
        );

        $received = 0.0;
        foreach ($payments as $p) {
            $received += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
        }
        $profit = 0.0;
        $tours = 0;
        foreach ($sales as $s) {
            $profit += (to_num($s['sell_price']) - to_num($s['cost_price'])) * to_num($s['rate_to_base'] ?: 1);
            $tours += (int) $s['tourists_count'];
        }
        $expSum = 0.0;
        foreach ($expenses as $e) {
            $expSum += to_num($e['amount']) * to_num($e['rate_to_base'] ?: 1);
        }

        // Surcharges
        $firstPay = [];
        foreach (Database::fetchAll('SELECT sale_id, paid_at FROM payments WHERE sale_id IS NOT NULL ORDER BY paid_at ASC') as $p) {
            if ($p['sale_id'] && !isset($firstPay[$p['sale_id']])) {
                $firstPay[$p['sale_id']] = $p['paid_at'];
            }
        }
        $surcharges = 0.0;
        foreach ($payments as $p) {
            if ($p['sale_id'] && isset($firstPay[$p['sale_id']]) && $firstPay[$p['sale_id']] !== $p['paid_at']) {
                $surcharges += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
            }
        }

        $allSales = Database::fetchAll('SELECT sell_price, cost_price, rate_to_base, partner_id FROM sales WHERE status="active"');
        $allPay = Database::fetchAll('SELECT amount, rate_to_base FROM payments');
        $pp = Database::fetchAll('SELECT amount, rate_to_base FROM partner_payments');

        $totalSell = 0; $totalPaid = 0; $partnerCost = 0; $partnerPaid = 0;
        foreach ($allSales as $s) {
            $totalSell += to_num($s['sell_price']) * to_num($s['rate_to_base'] ?: 1);
            if ($s['partner_id']) {
                $partnerCost += to_num($s['cost_price']) * to_num($s['rate_to_base'] ?: 1);
            }
        }
        foreach ($allPay as $p) {
            $totalPaid += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
        }
        foreach ($pp as $p) {
            $partnerPaid += to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
        }

        view('dashboard/index', [
            'user' => $user,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'base' => $base,
            'received' => round($received, 2),
            'newSales' => count($sales),
            'tours' => $tours,
            'newClients' => $newClients,
            'surcharges' => round($surcharges, 2),
            'clientsOwe' => round(max(0, $totalSell - $totalPaid), 2),
            'owePartners' => round(max(0, $partnerCost - $partnerPaid), 2),
            'profit' => round($profit, 2),
            'expenses' => round($expSum, 2),
            'isOwner' => Auth::isOwner($user),
        ]);
    }

    private function range(string $period, string $fromStr, string $toStr): array
    {
        $today = date('Y-m-d');
        switch ($period) {
            case 'yesterday':
                $d = date('Y-m-d', strtotime('-1 day'));
                return [$d . ' 00:00:00', $d . ' 23:59:59'];
            case 'week':
                return [date('Y-m-d', strtotime('-6 days')) . ' 00:00:00', $today . ' 23:59:59'];
            case 'month':
                return [date('Y-m-01') . ' 00:00:00', $today . ' 23:59:59'];
            case 'year':
                return [date('Y-01-01') . ' 00:00:00', $today . ' 23:59:59'];
            case 'all':
                return ['2000-01-01 00:00:00', $today . ' 23:59:59'];
            case 'custom':
                $f = $fromStr ?: $today;
                $t = $toStr ?: $today;
                return [$f . ' 00:00:00', $t . ' 23:59:59'];
            default:
                return [$today . ' 00:00:00', $today . ' 23:59:59'];
        }
    }
}
