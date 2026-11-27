<?php

class ReportController
{
    public function index(): void
    {
        Auth::requireOwner();
        $day = get('date') ?: date('Y-m-d');
        $from = $day . ' 00:00:00';
        $to = $day . ' 23:59:59';
        $base = Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD';

        $sales = Database::fetchAll(
            'SELECT s.*, c.created_at AS client_created, u.full_name AS seller_name, u.id AS seller_uid
             FROM sales s JOIN clients c ON c.id=s.client_id JOIN users u ON u.id=s.seller_id
             WHERE s.sale_date BETWEEN ? AND ?',
            [$from, $to]
        );
        $payments = Database::fetchAll(
            'SELECT p.*, s.seller_id FROM payments p LEFT JOIN sales s ON s.id=p.sale_id
             WHERE p.paid_at BETWEEN ? AND ?',
            [$from, $to]
        );
        $newClients = (int) Database::fetch(
            'SELECT COUNT(*) AS c FROM clients WHERE created_at BETWEEN ? AND ?',
            [$from, $to]
        )['c'];
        $expenses = Database::fetchAll('SELECT amount, rate_to_base FROM expenses WHERE `date`=?', [$day]);

        $firstPay = [];
        foreach (Database::fetchAll('SELECT sale_id, paid_at FROM payments WHERE sale_id IS NOT NULL ORDER BY paid_at') as $p) {
            if ($p['sale_id'] && !isset($firstPay[$p['sale_id']])) {
                $firstPay[$p['sale_id']] = $p['paid_at'];
            }
        }

        $tours = 0; $profit = 0; $receipts = 0; $surcharge = 0; $newPay = 0; $exp = 0; $repeat = 0;
        foreach ($sales as $s) {
            $tours += (int) $s['tourists_count'];
            $profit += (to_num($s['sell_price']) - to_num($s['cost_price'])) * to_num($s['rate_to_base'] ?: 1);
            if (strtotime($s['client_created']) < strtotime($from)) {
                $repeat++;
            }
        }
        foreach ($payments as $p) {
            $amt = to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
            $receipts += $amt;
            $isSur = $p['sale_id'] && isset($firstPay[$p['sale_id']]) && $firstPay[$p['sale_id']] !== $p['paid_at'];
            if ($isSur) {
                $surcharge += $amt;
            } else {
                $newPay += $amt;
            }
        }
        foreach ($expenses as $e) {
            $exp += to_num($e['amount']) * to_num($e['rate_to_base'] ?: 1);
        }

        $users = Database::fetchAll('SELECT id, full_name FROM users');
        $per = [];
        foreach ($users as $u) {
            $uSales = array_filter($sales, fn($s) => (string)$s['seller_uid'] === (string)$u['id']);
            $salesValue = 0; $uProfit = 0;
            foreach ($uSales as $s) {
                $r = to_num($s['rate_to_base'] ?: 1);
                $salesValue += to_num($s['sell_price']) * $r;
                $uProfit += (to_num($s['sell_price']) - to_num($s['cost_price'])) * $r;
            }
            $bySales = 0; $personal = 0; $surCnt = 0;
            foreach ($payments as $p) {
                $amt = to_num($p['amount']) * to_num($p['rate_to_base'] ?: 1);
                if ((string)($p['seller_id'] ?? '') === (string)$u['id']) {
                    $bySales += $amt;
                }
                if ((string)$p['received_by_id'] === (string)$u['id']) {
                    $personal += $amt;
                    if ($p['sale_id'] && isset($firstPay[$p['sale_id']]) && $firstPay[$p['sale_id']] !== $p['paid_at']) {
                        $surCnt++;
                    }
                }
            }
            if (count($uSales) || $personal || $bySales) {
                $per[] = [
                    'name' => $u['full_name'],
                    'salesCount' => count($uSales),
                    'salesValue' => $salesValue,
                    'bySales' => $bySales,
                    'personal' => $personal,
                    'surcharges' => $surCnt,
                    'profit' => $uProfit,
                ];
            }
        }

        view('reports/index', [
            'day' => $day,
            'base' => $base,
            'stats' => [
                ['Новых продаж', (string) count($sales)],
                ['Продано туров', (string) $tours],
                ['Новых клиентов', (string) $newClients],
                ['Повторных клиентов', (string) $repeat],
                ['Новые платежи', money($newPay, $base)],
                ['Доплаты', money($surcharge, $base)],
                ['Поступления', money($receipts, $base)],
                ['Расходы', money($exp, $base)],
                ['Прибыль', money($profit, $base)],
            ],
            'per' => $per,
        ]);
    }
}
