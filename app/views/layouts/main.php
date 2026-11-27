<?php
/** @var array $user */
/** @var string $contentView */
/** @var string $appName */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim((string) config('app.base_url', ''), '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = '/' . trim($path, '/');
if ($path !== '/') {
    $path = rtrim($path, '/');
}
$items = nav_items($user);
function is_nav_active(string $href, string $path): bool {
    if ($href === '/') return $path === '/';
    return $path === $href || str_starts_with($path, $href . '/');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
  <script>
    (function(){try{var t=localStorage.getItem('theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();
  </script>
</head>
<body>
<div class="layout">
  <div id="backdrop" class="backdrop" style="display:none" onclick="closeNav()"></div>
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
      <div class="brand-row">
        <div class="brand-mark">TC</div>
        <div>
          <div class="font-bold"><?= e($appName) ?></div>
          <div class="muted" style="font-size:11px">Туристическое агентство</div>
        </div>
      </div>
      <button type="button" class="theme-toggle" onclick="toggleTheme()" title="Тема">◐</button>
    </div>
    <div class="sidebar-body">
      <?php foreach ($items as $item): ?>
        <a class="nav-link <?= is_nav_active($item['href'], $path) ? 'nav-link-active' : '' ?>"
           href="<?= e(url($item['href'])) ?>"><?= e($item['label']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="sidebar-foot">
      <div class="font-bold"><?= e($user['full_name']) ?></div>
      <div class="muted" style="font-size:12px;margin-bottom:8px">
        <?= $user['role'] === 'owner' ? 'Владелец' : 'Сотрудник' ?>
      </div>
      <form method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-secondary btn-sm w-full" type="submit">Выйти</button>
      </form>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <button class="btn btn-secondary btn-sm" type="button" onclick="openNav()">☰</button>
      <div class="font-bold" style="flex:1"><?= e($appName) ?></div>
      <button type="button" class="theme-toggle" onclick="toggleTheme()">◐</button>
    </header>
    <main class="main">
      <?php require $contentView; ?>
    </main>
  </div>
</div>
<script>
function toggleTheme(){
  var cur=document.documentElement.getAttribute('data-theme')==='dark'?'dark':'light';
  var next=cur==='dark'?'light':'dark';
  document.documentElement.setAttribute('data-theme',next);
  try{localStorage.setItem('theme',next)}catch(e){}
}
function openNav(){document.getElementById('sidebar').classList.add('open');document.getElementById('backdrop').style.display='block'}
function closeNav(){document.getElementById('sidebar').classList.remove('open');document.getElementById('backdrop').style.display='none'}
</script>
</body>
</html>
