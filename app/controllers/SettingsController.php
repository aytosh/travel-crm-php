<?php

class SettingsController
{
    public function index(): void
    {
        Auth::requireOwner();
        view('settings/index', [
            'currencies' => Database::fetchAll('SELECT code, name FROM currencies WHERE active=1'),
            'base' => setting('baseCurrency', 'USD'),
            'agency' => setting('agencyName', 'Travel CRM'),
            'ok' => flash('ok'),
        ]);
    }

    public function save(): void
    {
        Auth::requireOwner();
        verify_csrf();
        $base = post('baseCurrency') ?: 'USD';
        $agency = post('agencyName') ?: 'Travel CRM';
        $this->upsertSetting('baseCurrency', $base);
        $this->upsertSetting('agencyName', $agency);
        Database::exec('UPDATE currencies SET is_base=0');
        Database::exec('UPDATE currencies SET is_base=1 WHERE code=?', [$base]);
        flash('ok', 'Настройки сохранены');
        redirect('/settings');
    }

    private function upsertSetting(string $key, string $value): void
    {
        if (Database::driver() === 'sqlite') {
            Database::exec(
                'INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                 ON CONFLICT(setting_key) DO UPDATE SET setting_value=excluded.setting_value',
                [$key, $value]
            );
            return;
        }
        Database::exec(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
             ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',
            [$key, $value]
        );
    }
}

