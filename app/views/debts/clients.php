<div class="page-header">
  <div><h1>Долги клиентов</h1><p class="sub">По <?= count($debts) ?> продажам</p></div>
  <div style="text-align:right"><div class="muted" style="font-size:13px">Итого долг</div><div class="font-bold text-danger" style="font-size:1.2rem"><?= e(money($total)) ?></div></div>
</div>
<?php if (!$debts): ?><div class="card muted">Задолженностей нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Клиент</th><th>Тур</th><th>Поездка</th><th>Стоимость</th><th>Остаток</th></tr></thead>
<tbody>
<?php foreach ($debts as $s): ?>
<tr>
  <td><a class="link" href="<?= e(url('/clients/'.$s['client_id'])) ?>"><?= e(trim($s['first_name'].' '.($s['last_name']??''))) ?></a>
    <div class="muted" style="font-size:12px"><?= e($s['phone']) ?></div></td>
  <td><a class="link" href="<?= e(url('/sales/'.$s['id'])) ?>"><?= e($s['tour_name']) ?></a></td>
  <td><?= e(format_date($s['trip_date'])) ?></td>
  <td><?= e(money($s['sell_price'],$s['currency'])) ?></td>
  <td><span class="badge badge-red"><?= e(money($s['remaining'],$s['currency'])) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
