<?php

class StaffController
{
    public function index(): void
    {
        $owner = Auth::requireOwner();
        $users = Database::fetchAll(
            'SELECT u.*,
              (SELECT COUNT(*) FROM sales s WHERE s.seller_id=u.id) AS sales_count
             FROM users u ORDER BY u.active DESC, u.full_name'
        );
        view('staff/index', [
            'users' => $users,
            'owner' => $owner,
            'error' => flash('error'),
            'ok' => flash('ok'),
        ]);
    }

    public function store(): void
    {
        Auth::requireOwner();
        verify_csrf();
        $fullName = post('full_name');
        $login = post('login');
        $password = post('password');
        $role = post('role') === 'owner' ? 'owner' : 'employee';
        if ($fullName === '' || $login === '' || strlen($password) < 5) {
            flash('error', 'Заполните имя, логин и пароль (мин. 5 символов)');
            redirect('/staff');
        }
        if (Database::fetch('SELECT id FROM users WHERE login=?', [$login])) {
            flash('error', 'Логин уже занят');
            redirect('/staff');
        }
        Database::insert(
            'INSERT INTO users (login, password_hash, full_name, role, active) VALUES (?,?,?,?,1)',
            [$login, password_hash($password, PASSWORD_BCRYPT), $fullName, $role]
        );
        flash('ok', 'Сотрудник создан');
        redirect('/staff');
    }

    public function toggle(): void
    {
        $owner = Auth::requireOwner();
        verify_csrf();
        $id = post('id');
        $active = post('active') === '1' ? 1 : 0;
        if ($id && $id !== (string) $owner['id']) {
            Database::exec('UPDATE users SET active=? WHERE id=?', [$active, $id]);
        }
        redirect('/staff');
    }

    public function resetPassword(): void
    {
        Auth::requireOwner();
        verify_csrf();
        $id = post('id');
        $password = post('password');
        if ($id && strlen($password) >= 5) {
            Database::exec(
                'UPDATE users SET password_hash=? WHERE id=?',
                [password_hash($password, PASSWORD_BCRYPT), $id]
            );
            flash('ok', 'Пароль обновлён');
        }
        redirect('/staff');
    }
}
