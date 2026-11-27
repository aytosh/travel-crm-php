<?php

class ExpenseController
{
    public function index(): void
    {
        Auth::requireOwner();
        $expenses = Database::fetchAll('SELECT * FROM expenses ORDER BY `date` DESC LIMIT 200');
        $currencies = Database::fetchAll('SELECT code, name FROM currencies WHERE active=1');
        $base = Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD';
        $total = 0.0;
        foreach ($expenses as $e) {
            $total += to_num($e['amount']) * to_num($e['rate_to_base'] ?: 1);
        }
        view('expenses/index', compact('expenses', 'currencies', 'base', 'total'));
    }

    public function store(): void
    {
        $user = Auth::requireOwner();
        verify_csrf();
        $amount = parse_number(post('amount'));
        if ($amount <= 0) {
            flash('error', 'Введите сумму');
            redirect('/expenses');
        }
        Database::insert(
            'INSERT INTO expenses (category, amount, currency, rate_to_base, `date`, comment, created_by_id)
             VALUES (?,?,?,?,?,?,?)',
            [
                post('category') ?: 'other', $amount, post('currency') ?: 'USD', 1,
                post('date') ?: date('Y-m-d'), post('comment') ?: null, $user['id'],
            ]
        );
        redirect('/expenses');
    }
}
