<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Вход — <?= e($appName) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
  <script>
    (function(){try{var t=localStorage.getItem('theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();
  </script>
</head>
<body>
<div class="login-shell">
  <button type="button" class="theme-toggle" style="position:absolute;top:16px;right:16px" onclick="var c=document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark';document.documentElement.setAttribute('data-theme',c);localStorage.setItem('theme',c)">◐</button>
  <div class="login-card">
    <div class="brand-mark" style="margin-bottom:12px">TC</div>
    <div class="font-bold" style="font-size:1.25rem"><?= e($appName) ?></div>
    <div class="muted" style="margin:4px 0 20px;font-size:14px">Вход в систему агентства</div>

    <?php if (!empty($error)): ?>
      <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/login')) ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="login">Логин</label>
        <input class="input" id="login" name="login" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label class="label" for="password">Пароль</label>
        <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary w-full" type="submit">Войти</button>
    </form>
    <div class="muted" style="font-size:12px;margin-top:16px">Демо: owner / owner123</div>
  </div>
</div>
</body>
</html>
