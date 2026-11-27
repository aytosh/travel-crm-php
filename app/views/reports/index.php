<div class="page-header">
  <div><h1>Ежедневный отчёт</h1><p class="sub">За <?= e(format_date($day)) ?></p></div>
  <form method="get" action="<?= e(url('/reports')) ?>" class="row">
    <input class="input" style="width:auto" type="date" name="date" value="<?= e($day) ?>">
    <button class="btn btn-secondary">Показать</button>
  </form>
</div>
<div class="grid-3 mb-4">
  <?php foreach ($stats as [$label, $value]): ?>
    <div class="card"><div class="stat-label"><?= e($label) ?></div><div class="stat-value" style="font-size:1.2rem"><?= e($value) ?></div></div>
  <?php endforeach; ?>
</div>
<h2 style="font-size:1.1rem;margin:0 0 12px">По сотрудникам</h2>
<?php if (!$per): ?><div class="card muted">Нет активности за день</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Сотрудник</th><th>Продаж</th><th>Сумма</th><th>По его продажам</th><th>Принял лично</th><th>Доплат</th><th>Прибыль</th></tr></thead>
<tbody>
<?php foreach ($per as $r): ?>
<tr>
  <td class="font-bold"><?= e($r['name']) ?></td>
  <td><?= (int)$r['salesCount'] ?></td>
  <td><?= e(money($r['salesValue'],$base)) ?></td>
  <td><?= e(money($r['bySales'],$base)) ?></td>
  <td><?= e(money($r['personal'],$base)) ?></td>
  <td><?= (int)$r['surcharges'] ?></td>
  <td><?= e(money($r['profit'],$base)) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
