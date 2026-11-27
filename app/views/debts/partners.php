<div class="page-header">
  <div><h1>Долги партнёрам</h1><p class="sub">Обязательства перед поставщиками</p></div>
  <div style="text-align:right"><div class="muted" style="font-size:13px">Итого к оплате</div><div class="font-bold text-warning" style="font-size:1.2rem"><?= e(money($total)) ?></div></div>
</div>
<?php if (!$rows): ?><div class="card muted">Обязательств нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Партнёр</th><th>Валюта</th><th>Закупка</th><th>Оплачено</th><th>Остаток</th></tr></thead>
<tbody>
<?php foreach ($rows as $p): ?>
<tr>
  <td><a class="link" href="<?= e(url('/partners/'.$p['id'])) ?>"><?= e($p['name']) ?></a></td>
  <td><?= e($p['currency']) ?></td>
  <td><?= e(money($p['cost'],$p['currency'])) ?></td>
  <td><?= e(money($p['paid'],$p['currency'])) ?></td>
  <td><?= $p['remaining']>0 ? '<span class="badge badge-amber">'.e(money($p['remaining'],$p['currency'])).'</span>' : '<span class="badge badge-green">нет</span>' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
