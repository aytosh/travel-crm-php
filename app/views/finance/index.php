<div class="page-header">
  <div><h1>Финансы</h1><p class="sub">Отчётная валюта: <?= e($base) ?></p></div>
</div>
<div class="card max-w-2xl" style="padding:0">
<table class="table">
<tbody>
<?php foreach ($rows as [$label, $value, $color]): ?>
<tr>
  <td><?= e($label) ?></td>
  <td style="text-align:right;font-weight:700<?= $color ? ';color:var(--'.$color.')' : '' ?>"><?= e($value) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<p class="muted" style="font-size:12px;margin-top:12px;max-width:42rem">Авансы клиентов не считаются чистой прибылью автоматически: прибыль = стоимость продаж − себестоимость − операционные расходы.</p>
