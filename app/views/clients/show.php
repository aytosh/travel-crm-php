<?php $debt = to_num($totalSell) - to_num($totalPaid); ?>
<div class="page-header">
  <div>
    <h1><?= e(trim($client['first_name'] . ' ' . ($client['last_name'] ?? ''))) ?></h1>
    <p class="sub"><?= e($client['phone']) ?></p>
  </div>
  <div class="row">
    <a class="btn btn-primary" href="<?= e(url('/sales/new?client_id=' . $client['id'])) ?>">+ Новая продажа</a>
    <a class="btn btn-secondary" href="<?= e(url('/clients/' . $client['id'] . '/edit')) ?>">Изменить</a>
  </div>
</div>

<div class="grid-3 mb-4">
  <div class="card"><div class="stat-label">Сумма покупок</div><div class="stat-value"><?= e(money($totalSell)) ?></div></div>
  <div class="card"><div class="stat-label">Оплачено</div><div class="stat-value text-success"><?= e(money($totalPaid)) ?></div></div>
  <div class="card"><div class="stat-label">Задолженность</div><div class="stat-value <?= $debt > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($debt)) ?></div></div>
</div>

<div class="grid-3 mb-4">
  <div class="card"><div class="label">Email</div><?= e($client['email'] ?? '—') ?></div>
  <div class="card"><div class="label">Менеджер</div><?= e($client['manager_name'] ?? '—') ?></div>
  <div class="card"><div class="label">Комментарий</div><?= e($client['note'] ?? '—') ?></div>
</div>

<h2 style="font-size:1.1rem;margin:24px 0 12px">История покупок</h2>
<?php if (!$sales): ?><div class="card muted">Продаж пока нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Тур</th><th>Страна</th><th>Дата</th><th>Стоимость</th><th>Остаток</th></tr></thead>
<tbody>
<?php foreach ($sales as $s): $rem = to_num($s['sell_price']) - to_num($s['paid']); ?>
<tr>
  <td><a class="link" href="<?= e(url('/sales/' . $s['id'])) ?>"><?= e($s['tour_name']) ?></a></td>
  <td><?= e($s['country']) ?></td>
  <td><?= e(format_date($s['sale_date'])) ?></td>
  <td><?= e(money($s['sell_price'], $s['currency'])) ?></td>
  <td><?= $rem > 0 ? '<span class="badge badge-red">'.e(money($rem,$s['currency'])).'</span>' : '<span class="badge badge-green">оплачено</span>' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<h2 style="font-size:1.1rem;margin:24px 0 12px">История платежей</h2>
<?php if (!$payments): ?><div class="card muted">Платежей пока нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Дата</th><th>Продажа</th><th>Сумма</th><th>Способ</th><th>Принял</th></tr></thead>
<tbody>
<?php foreach ($payments as $p): ?>
<tr>
  <td><?= e(format_datetime($p['paid_at'])) ?></td>
  <td><?= e($p['tour_name'] ?? '—') ?></td>
  <td><?= e(money($p['amount'], $p['currency'])) ?></td>
  <td><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?></td>
  <td class="muted"><?= e($p['receiver_name']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
