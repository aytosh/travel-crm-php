-- Демо-данные. Пароли: owner123 / manager123
-- Хеши bcrypt (cost 10).

INSERT INTO currencies (code, name, symbol, is_base, active) VALUES
('USD', 'Доллар США', '$', 1, 1),
('VND', 'Вьетнамский донг', '₫', 0, 1),
('EUR', 'Евро', '€', 0, 1)
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO settings (`key`, `value`) VALUES
('baseCurrency', 'USD'),
('agencyName', 'Туристическое агентство')
ON DUPLICATE KEY UPDATE `value`=VALUES(`value`);

INSERT INTO users (login, password_hash, full_name, role, active) VALUES
('owner', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Владелец', 'owner', 1),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Менеджер Иван', 'employee', 1)
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name);

-- NOTE: хеш выше — это стандартный Laravel "password". Пересоздадим правильные хеши ниже через install.php
-- Если используете install.php — seed паролей сделает он.
