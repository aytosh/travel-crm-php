<div class="page-header">
  <div><h1>Продажи</h1><p class="sub">Всего: <?= count($sales) ?></p></div>
  <a class="btn btn-primary" href="<?= e(url('/sales/new')) ?>">+ Новая продажа</a>
</div>
<?php if (!$sales): ?><div class="card muted">Продаж пока нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Тур</th><th>Клиент</th><th>Дата</th><th>Стоимость</th><th>Остаток</th><th>Продавец</th></tr></thead>
<tbody>
<?php foreach ($sales as $s): $rem = to_num($s['sell_price']) - to_num($s['paid']); ?>
<tr>
  <td>
    <a class="link" href="<?= e(url('/sales/' . $s['id'])) ?>"><?= e($s['tour_name']) ?></a>
    <div class="muted" style="font-size:12px"><?= e($s['country']) ?><?= $s['partner_name'] ? ' · ' . e($s['partner_name']) : '' ?></div>
  </td>
  <td><?= e(trim($s['first_name'] . ' ' . ($s['last_name'] ?? ''))) ?></td>
  <td><?= e(format_date($s['sale_date'])) ?></td>
  <td><?= e(money($s['sell_price'], $s['currency'])) ?></td>
  <td><?= $rem > 0 ? '<span class="badge badge-red">'.e(money($rem,$s['currency'])).'</span>' : '<span class="badge badge-green">оплачено</span>' ?></td>
  <td class="muted"><?= e($s['seller_name']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
