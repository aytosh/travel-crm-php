<div class="page-header">
  <div><h1>Расходы</h1><p class="sub">Всего: <?= e(money($total, $base)) ?></p></div>
</div>
<?php if ($err = flash('error')): ?><div class="alert-error"><?= e($err) ?></div><?php endif; ?>
<div class="grid-2" style="align-items:start">
  <div>
    <?php if (!$expenses): ?><div class="card muted">Расходов пока нет</div>
    <?php else: ?>
    <div class="card table-wrap" style="padding:0">
    <table class="table">
      <thead><tr><th>Дата</th><th>Категория</th><th>Сумма</th><th>Комментарий</th></tr></thead>
      <tbody>
      <?php foreach ($expenses as $e): ?>
        <tr>
          <td><?= e(format_date($e['expense_date'] ?? $e['date'] ?? null)) ?></td>
          <td><?= e(EXPENSE_CATEGORIES[$e['category']] ?? $e['category']) ?></td>
          <td class="font-bold"><?= e(money($e['amount'],$e['currency'])) ?></td>
          <td class="muted"><?= e($e['comment'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= e(url('/expenses')) ?>" class="card stack">
    <?= csrf_field() ?>
    <h3 style="margin:0">Добавить расход</h3>
    <div class="field"><label class="label">Категория</label>
      <select class="select" name="category">
        <?php foreach (EXPENSE_CATEGORIES as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label class="label">Сумма</label><input class="input" type="number" step="0.01" name="amount" required></div>
    <div class="field"><label class="label">Валюта</label>
      <select class="select" name="currency">
        <?php foreach ($currencies as $c): ?><option value="<?= e($c['code']) ?>" <?= $c['code']===$base?'selected':'' ?>><?= e($c['code']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label class="label">Дата</label><input class="input" type="date" name="date" value="<?= e(date('Y-m-d')) ?>"></div>
    <div class="field"><label class="label">Комментарий</label><input class="input" name="comment"></div>
    <button class="btn btn-primary">Добавить</button>
  </form>
</div>
