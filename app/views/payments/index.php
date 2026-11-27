<div class="page-header">
  <div>
    <h1>Платежи</h1>
    <p class="sub">Платежи добавляются из карточки продажи. Доплаты не создают новую продажу.</p>
  </div>
</div>
<?php if (!$payments): ?><div class="card muted">Платежей пока нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Дата</th><th>Клиент</th><th>Продажа</th><th>Сумма</th><th>Способ</th><th>Принял</th></tr></thead>
<tbody>
<?php foreach ($payments as $p): ?>
<tr>
  <td><?= e(format_datetime($p['paid_at'])) ?></td>
  <td><a class="link" href="<?= e(url('/clients/'.$p['client_id'])) ?>"><?= e(trim($p['first_name'].' '.($p['last_name']??''))) ?></a></td>
  <td><?= $p['sale_id_val'] ? '<a class="link" href="'.e(url('/sales/'.$p['sale_id_val'])).'">'.e($p['tour_name']).'</a>' : '—' ?></td>
  <td class="font-bold"><?= e(money($p['amount'],$p['currency'])) ?></td>
  <td><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?></td>
  <td class="muted"><?= e($p['receiver_name']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
