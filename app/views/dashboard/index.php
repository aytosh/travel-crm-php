<?php
$labels = [
    'today' => 'Сегодня', 'yesterday' => 'Вчера', 'week' => 'Неделя',
    'month' => 'Месяц', 'year' => 'Год', 'all' => 'Всё время', 'custom' => 'Период',
];
?>
<div class="page-header">
  <div>
    <h1>Здравствуйте, <?= e($user['full_name']) ?></h1>
    <p class="sub">Период: <?= e($labels[$period] ?? $period) ?> (<?= e(format_date($from)) ?> — <?= e(format_date($to)) ?>) · валюта <?= e($base) ?></p>
  </div>
</div>

<div class="row mb-4">
  <div class="row" style="gap:0">
    <?php foreach (['today','yesterday','week','month','year','all'] as $p): ?>
      <a class="period-chip <?= $period === $p ? 'period-chip-active' : '' ?>" href="<?= e(url('/?period=' . $p)) ?>"><?= e($labels[$p]) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?= e(url('/')) ?>" class="row">
    <input type="hidden" name="period" value="custom">
    <input class="input" style="width:auto;height:32px" type="date" name="from" value="<?= e(substr($from,0,10)) ?>">
    <input class="input" style="width:auto;height:32px" type="date" name="to" value="<?= e(substr($to,0,10)) ?>">
    <button class="btn btn-secondary btn-sm">Применить</button>
  </form>
</div>

<div class="grid-3">
  <a class="card" href="<?= e(url('/payments')) ?>">
    <div class="stat-label">Получено денег</div>
    <div class="stat-value text-success"><?= e(money($received, $base)) ?></div>
  </a>
  <a class="card" href="<?= e(url('/sales')) ?>">
    <div class="stat-label">Новых продаж</div>
    <div class="stat-value"><?= (int)$newSales ?></div>
  </a>
  <a class="card" href="<?= e(url('/sales')) ?>">
    <div class="stat-label">Продано туров (туристов)</div>
    <div class="stat-value"><?= (int)$tours ?></div>
  </a>
  <a class="card" href="<?= e(url('/clients')) ?>">
    <div class="stat-label">Новых клиентов</div>
    <div class="stat-value"><?= (int)$newClients ?></div>
  </a>
  <a class="card" href="<?= e(url('/payments')) ?>">
    <div class="stat-label">Получено доплат</div>
    <div class="stat-value text-success"><?= e(money($surcharges, $base)) ?></div>
  </a>
  <a class="card" href="<?= e(url('/debts/clients')) ?>">
    <div class="stat-label">Должны клиенты</div>
    <div class="stat-value text-danger"><?= e(money($clientsOwe, $base)) ?></div>
  </a>
  <?php if ($isOwner): ?>
  <a class="card" href="<?= e(url('/debts/partners')) ?>">
    <div class="stat-label">Должны партнёрам</div>
    <div class="stat-value text-warning"><?= e(money($owePartners, $base)) ?></div>
  </a>
  <a class="card" href="<?= e(url('/finance')) ?>">
    <div class="stat-label">Общая прибыль</div>
    <div class="stat-value text-success"><?= e(money($profit, $base)) ?></div>
  </a>
  <a class="card" href="<?= e(url('/expenses')) ?>">
    <div class="stat-label">Расходы</div>
    <div class="stat-value text-danger"><?= e(money($expenses, $base)) ?></div>
  </a>
  <?php endif; ?>
</div>
