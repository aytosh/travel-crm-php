<?php

class ClientController
{
    public function index(): void
    {
        Auth::requireUser();
        $q = get('q');
        if ($q !== '') {
            $like = '%' . $q . '%';
            $clients = Database::fetchAll(
                'SELECT c.*, u.full_name AS manager_name,
                  (SELECT COALESCE(SUM(sell_price),0) FROM sales s WHERE s.client_id=c.id) AS total_sell,
                  (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.client_id=c.id) AS total_paid
                 FROM clients c LEFT JOIN users u ON u.id=c.manager_id
                 WHERE c.first_name LIKE ? OR c.last_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?
                 ORDER BY c.created_at DESC',
                [$like, $like, $like, $like]
            );
        } else {
            $clients = Database::fetchAll(
                'SELECT c.*, u.full_name AS manager_name,
                  (SELECT COALESCE(SUM(sell_price),0) FROM sales s WHERE s.client_id=c.id) AS total_sell,
                  (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.client_id=c.id) AS total_paid
                 FROM clients c LEFT JOIN users u ON u.id=c.manager_id
                 ORDER BY c.created_at DESC'
            );
        }
        view('clients/index', compact('clients', 'q'));
    }

    public function create(): void
    {
        $user = Auth::requireUser();
        $employees = Auth::isOwner($user)
            ? Database::fetchAll('SELECT id, full_name FROM users WHERE active=1 ORDER BY full_name')
            : [];
        view('clients/form', [
            'client' => null,
            'employees' => $employees,
            'isOwner' => Auth::isOwner($user),
            'error' => null,
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireUser();
        verify_csrf();
        $first = post('first_name');
        $phone = post('phone');
        if ($first === '' || $phone === '') {
            flash('error', 'Имя и телефон обязательны');
            redirect('/clients/new');
        }
        $norm = preg_replace('/\D+/', '', $phone);
        $all = Database::fetchAll('SELECT id, phone FROM clients');
        foreach ($all as $c) {
            if (preg_replace('/\D+/', '', $c['phone']) === $norm) {
                flash('error', 'Клиент с таким телефоном уже есть');
                redirect('/clients/new');
            }
        }
        $managerId = Auth::isOwner($user) ? (post('manager_id') ?: null) : $user['id'];
        $id = Database::insert(
            'INSERT INTO clients (first_name, last_name, phone, email, note, manager_id) VALUES (?,?,?,?,?,?)',
            [$first, post('last_name') ?: null, $phone, post('email') ?: null, post('note') ?: null, $managerId]
        );
        redirect('/clients/' . $id);
    }

    public function show(string $id): void
    {
        Auth::requireUser();
        $client = Database::fetch(
            'SELECT c.*, u.full_name AS manager_name FROM clients c LEFT JOIN users u ON u.id=c.manager_id WHERE c.id=?',
            [$id]
        );
        if (!$client) {
            http_response_code(404);
            echo 'Клиент не найден';
            return;
        }
        $sales = Database::fetchAll(
            'SELECT s.*, (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.sale_id=s.id) AS paid
             FROM sales s WHERE s.client_id=? ORDER BY s.sale_date DESC',
            [$id]
        );
        $payments = Database::fetchAll(
            'SELECT p.*, s.tour_name, u.full_name AS receiver_name
             FROM payments p
             LEFT JOIN sales s ON s.id=p.sale_id
             JOIN users u ON u.id=p.received_by_id
             WHERE p.client_id=? ORDER BY p.paid_at DESC',
            [$id]
        );
        $totalSell = 0; $totalPaid = 0;
        foreach ($sales as $s) {
            $totalSell += to_num($s['sell_price']);
        }
        foreach ($payments as $p) {
            $totalPaid += to_num($p['amount']);
        }
        view('clients/show', compact('client', 'sales', 'payments', 'totalSell', 'totalPaid'));
    }

    public function edit(string $id): void
    {
        $user = Auth::requireUser();
        $client = Database::fetch('SELECT * FROM clients WHERE id=?', [$id]);
        if (!$client) {
            http_response_code(404);
            echo 'Клиент не найден';
            return;
        }
        $employees = Auth::isOwner($user)
            ? Database::fetchAll('SELECT id, full_name FROM users WHERE active=1 ORDER BY full_name')
            : [];
        view('clients/form', [
            'client' => $client,
            'employees' => $employees,
            'isOwner' => Auth::isOwner($user),
            'error' => flash('error'),
        ]);
    }

    public function update(string $id): void
    {
        $user = Auth::requireUser();
        verify_csrf();
        $first = post('first_name');
        $phone = post('phone');
        if ($first === '' || $phone === '') {
            flash('error', 'Имя и телефон обязательны');
            redirect('/clients/' . $id . '/edit');
        }
        $data = [$first, post('last_name') ?: null, $phone, post('email') ?: null, post('note') ?: null];
        if (Auth::isOwner($user)) {
            $data[] = post('manager_id') ?: null;
            $data[] = $id;
            Database::exec(
                'UPDATE clients SET first_name=?, last_name=?, phone=?, email=?, note=?, manager_id=? WHERE id=?',
                $data
            );
        } else {
            $data[] = $id;
            Database::exec(
                'UPDATE clients SET first_name=?, last_name=?, phone=?, email=?, note=? WHERE id=?',
                $data
            );
        }
        redirect('/clients/' . $id);
    }
}
