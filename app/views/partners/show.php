<div class="page-header">
  <div>
    <h1><?= e($partner['name']) ?></h1>
    <p class="sub"><?= e(PARTNER_SCHEDULES[$partner['schedule_type']] ?? $partner['schedule_type']) ?></p>
  </div>
</div>
<div class="grid-3 mb-4">
  <div class="card"><div class="stat-label">Всего закупка</div><div class="stat-value"><?= e(money($cost,$partner['currency'])) ?></div></div>
  <div class="card"><div class="stat-label">Оплачено</div><div class="stat-value text-success"><?= e(money($paid,$partner['currency'])) ?></div></div>
  <div class="card"><div class="stat-label">Остаток</div><div class="stat-value <?= $remaining>0?'text-warning':'text-success' ?>"><?= e(money($remaining,$partner['currency'])) ?></div></div>
</div>
<div class="grid-3 mb-4">
  <div class="card"><div class="label">Контакт</div><?= e($partner['contact_person'] ?? '—') ?></div>
  <div class="card"><div class="label">Телефон</div><?= e($partner['phone'] ?? '—') ?></div>
  <div class="card"><div class="label">Email</div><?= e($partner['email'] ?? '—') ?></div>
</div>
<div class="grid-2 mb-4">
  <div class="card">
    <h3 style="margin:0 0 12px">Бронирования</h3>
    <?php if (!$sales): ?><div class="muted">Нет</div>
    <?php else: ?><div class="table-wrap"><table class="table">
      <thead><tr><th>Тур</th><th>Клиент</th><th>Закупка</th><th>Срок</th></tr></thead>
      <tbody>
      <?php foreach ($sales as $s): ?>
        <tr>
          <td><a class="link" href="<?= e(url('/sales/'.$s['id'])) ?>"><?= e($s['tour_name']) ?></a></td>
          <td><?= e(trim($s['first_name'].' '.($s['last_name']??''))) ?></td>
          <td><?= e(money($s['cost_price'],$s['currency'])) ?></td>
          <td><?= e(format_date($s['partner_due_date'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
  </div>
  <div class="card">
    <h3 style="margin:0 0 12px">Оплатить партнёру</h3>
    <form method="post" action="<?= e(url('/partners/'.$partner['id'].'/payments')) ?>" class="stack">
      <?= csrf_field() ?>
      <div class="field"><label class="label">Сумма</label><input class="input" type="number" step="0.01" name="amount" required value="<?= $remaining>0?e($remaining):'' ?>"></div>
      <div class="field"><label class="label">Способ</label>
        <select class="select" name="method">
          <?php foreach (PAYMENT_METHODS as $k=>$v): ?><option value="<?= e($k) ?>" <?= $k==='bank_transfer'?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label class="label">Дата</label><input class="input" type="date" name="paid_at" value="<?= e(date('Y-m-d')) ?>"></div>
      <div class="field"><label class="label">Комментарий</label><input class="input" name="comment"></div>
      <button class="btn btn-primary">Оплатить</button>
    </form>
  </div>
</div>
<div class="card">
  <h3 style="margin:0 0 12px">История переводов</h3>
  <?php if (!$payments): ?><div class="muted">Переводов ещё не было</div>
  <?php else: ?><div class="table-wrap"><table class="table">
    <thead><tr><th>Дата</th><th>Сумма</th><th>Способ</th><th>Провёл</th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><?= e(format_datetime($p['paid_at'])) ?></td>
        <td class="font-bold"><?= e(money($p['amount'],$p['currency'])) ?></td>
        <td><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?></td>
        <td class="muted"><?= e($p['paid_by_name']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
