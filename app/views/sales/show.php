<div class="page-header">
  <div>
    <h1><?= e($sale['tour_name']) ?></h1>
    <p class="sub"><?= e($sale['country']) ?> · продажа от <?= e(format_date($sale['sale_date'])) ?></p>
  </div>
  <?= $remaining <= 0
    ? '<span class="badge badge-green">Полностью оплачено</span>'
    : '<span class="badge badge-red">Долг '.e(money($remaining,$sale['currency'])).'</span>' ?>
</div>

<?php if ($err = flash('error')): ?><div class="alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="grid-3 mb-4">
  <div class="card"><div class="stat-label">Полная стоимость</div><div class="stat-value"><?= e(money($sale['sell_price'],$sale['currency'])) ?></div></div>
  <div class="card"><div class="stat-label">Оплачено</div><div class="stat-value text-success"><?= e(money($paid,$sale['currency'])) ?></div></div>
  <div class="card"><div class="stat-label">Остаток долга</div><div class="stat-value <?= $remaining>0?'text-danger':'text-success' ?>"><?= e(money($remaining,$sale['currency'])) ?></div></div>
</div>

<div class="grid-2 mb-4">
  <div class="card">
    <h3 style="margin:0 0 12px">Детали</h3>
    <div class="stack" style="font-size:14px;gap:8px">
      <div style="display:flex;justify-content:space-between"><span class="muted">Клиент</span><a class="link" href="<?= e(url('/clients/'.$sale['client_id'])) ?>"><?= e(trim($sale['first_name'].' '.($sale['last_name']??''))) ?></a></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Телефон</span><span><?= e($sale['phone']) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Поездка</span><span><?= e(format_date($sale['trip_date'])) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Туристов</span><span><?= (int)$sale['tourists_count'] ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Продавец</span><span><?= e($sale['seller_name']) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Партнёр</span><span><?= $sale['partner_name'] ? '<a class="link" href="'.e(url('/partners/'.$sale['partner_id'])).'">'.e($sale['partner_name']).'</a>' : '—' ?></span></div>
    </div>
  </div>
  <div class="card">
    <h3 style="margin:0 0 12px">Финансы</h3>
    <div class="stack" style="font-size:14px;gap:8px">
      <div style="display:flex;justify-content:space-between"><span class="muted">Для клиента</span><span><?= e(money($sale['sell_price'],$sale['currency'])) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Закупка</span><span><?= e(money($sale['cost_price'],$sale['currency'])) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span class="muted">Прибыль</span><span class="font-bold text-success"><?= e(money($profit,$sale['currency'])) ?></span></div>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <h3 style="margin:0 0 12px">История платежей</h3>
    <?php if (!$payments): ?><div class="muted">Платежей ещё нет</div>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Дата</th><th>Сумма</th><th>Способ</th><th>Принял</th></tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= e(format_datetime($p['paid_at'])) ?></td>
          <td><?= e(money($p['amount'],$p['currency'])) ?></td>
          <td><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?></td>
          <td class="muted"><?= e($p['receiver_name']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3 style="margin:0 0 12px">Добавить платёж</h3>
    <p class="muted" style="font-size:13px;margin-top:0">Доплата не создаёт новую продажу. Продавец и получатель денег учитываются раздельно.</p>
    <form method="post" action="<?= e(url('/sales/'.$sale['id'].'/payments')) ?>" class="stack">
      <?= csrf_field() ?>
      <div class="grid-2">
        <div class="field"><label class="label">Сумма (<?= e($sale['currency']) ?>)</label>
          <input class="input" type="number" step="0.01" name="amount" required value="<?= $remaining>0?e($remaining):'' ?>"></div>
        <div class="field"><label class="label">Способ</label>
          <select class="select" name="method">
            <?php foreach (PAYMENT_METHODS as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
          </select></div>
      </div>
      <div class="grid-2">
        <div class="field"><label class="label">Дата</label><input class="input" type="date" name="paid_at" value="<?= e(date('Y-m-d')) ?>"></div>
        <?php if (Auth::isOwner($user)): ?>
        <div class="field"><label class="label">Деньги принял</label>
          <select class="select" name="received_by_id">
            <?php foreach ($employees as $e): ?>
              <option value="<?= (int)$e['id'] ?>" <?= (string)$e['id']===(string)$user['id']?'selected':'' ?>><?= e($e['full_name']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <?php endif; ?>
      </div>
      <div class="field"><label class="label">Комментарий</label><input class="input" name="comment"></div>
      <button class="btn btn-primary">Добавить платёж</button>
    </form>
  </div>
</div>
