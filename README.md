# Travel CRM (PHP + MySQL)

CRM для туристического агентства под **классический shared-хостинг** (cPanel / PHP / MySQL).  
Node.js не требуется.

## Что умеет

- Вход по логину/паролю, роли **Владелец** / **Сотрудник**
- Главная панель с фильтрами периода
- Клиенты (поиск, дубли телефона, карточка)
- Продажи + несколько платежей к одной продаже (доплата ≠ новая продажа)
- Разделение продавца и сотрудника, принявшего деньги
- Партнёры, долги, финансы, расходы, сотрудники, отчёты, настройки
- Светлая / тёмная тема
- Интерфейс на русском

## Требования хостинга

- PHP **8.0+** (рекомендуется 8.1/8.2)
- MySQL 5.7+ или MariaDB 10.3+
- Расширения: `pdo_mysql`, `mbstring`, `session`
- Apache с `mod_rewrite` (или аналог)

## Установка на shared-хостинг

### 1. Файлы

Загрузите проект так, чтобы **корень сайта** указывал на папку `public/`:

```
/home/user/
  travel-crm/          ← app, config, sql (вне web-root по возможности)
    public/            ← это Document Root (public_html)
      index.php
      install.php
      assets/
      .htaccess
```

Если Document Root нельзя сменить — загрузите **содержимое `public/`** в `public_html`, а папки `app`, `config`, `sql` рядом (на уровень выше `public_html`) и поправьте путь в `index.php`:

```php
require_once dirname(__DIR__) . '/app/bootstrap.php';
```

Этот путь уже правильный, если структура такая:

```
public_html/     ← содержимое public/
../app/
../config/
../sql/
```

### 2. Конфиг

```bash
cp config/config.example.php config/config.php
```

Укажите MySQL от хостинга: host, name, user, pass.  
Если сайт в подпапке (`example.com/crm`), задайте:

```php
'base_url' => '/crm',
```

и раскомментируйте `RewriteBase /crm/` в `public/.htaccess`.

### 3. Установка БД

1. Откройте в браузере: `https://ваш-сайт/install.php`
2. Дождитесь «Готово»
3. **Сразу удалите** `public/install.php`

Демо-доступ:

- Владелец: `owner` / `owner123`
- Сотрудник: `manager` / `manager123`

Смените пароли в разделе «Сотрудники».

### 4. Альтернатива без install.php

Импортируйте в phpMyAdmin:

1. `sql/schema.sql`
2. затем создайте пользователей вручную или снова через `install.php` (он проставит bcrypt-пароли)

## Локальная проверка

Нужны PHP и MySQL. Пример с PHP built-in server (Document Root = `public`):

```bash
# после настройки config.php и установки БД
php -S localhost:8080 -t public
```

Откройте http://localhost:8080

## Безопасность

- `config/config.php` не публикуйте и не коммитьте
- После установки удалите `install.php`
- Включите HTTPS на хостинге
- Папки `app/`, `config/`, `sql/` закрыты `.htaccess` (`Require all denied`)

## Стек

Чистый PHP (без Composer/Laravel) + PDO/MySQL + серверный HTML.  
Деплой: FTP/SFTP или файловый менеджер cPanel.
