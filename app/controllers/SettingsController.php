<?php

class SettingsController
{
    public function index(): void
    {
        Auth::requireOwner();
        view('settings/index', [
            'currencies' => Database::fetchAll('SELECT code, name FROM currencies WHERE active=1'),
            'base' => Database::fetch("SELECT `value` FROM settings WHERE `key`='baseCurrency'")['value'] ?? 'USD',
            'agency' => Database::fetch("SELECT `value` FROM settings WHERE `key`='agencyName'")['value'] ?? 'Travel CRM',
            'ok' => flash('ok'),
        ]);
    }

    public function save(): void
    {
        Auth::requireOwner();
        verify_csrf();
        $base = post('baseCurrency') ?: 'USD';
        $agency = post('agencyName') ?: 'Travel CRM';
        Database::exec(
            'INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)',
            ['baseCurrency', $base]
        );
        Database::exec(
            'INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)',
            ['agencyName', $agency]
        );
        Database::exec('UPDATE currencies SET is_base=0');
        Database::exec('UPDATE currencies SET is_base=1 WHERE code=?', [$base]);
        flash('ok', 'Настройки сохранены');
        redirect('/settings');
    }
}
