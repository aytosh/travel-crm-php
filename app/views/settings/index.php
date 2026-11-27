<div class="page-header"><h1>Настройки</h1></div>
<?php if (!empty($ok)): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/settings')) ?>" class="card max-w-xl stack">
  <?= csrf_field() ?>
  <div class="field"><label class="label">Название агентства</label><input class="input" name="agencyName" value="<?= e($agency) ?>"></div>
  <div class="field"><label class="label">Основная валюта отчётности</label>
    <select class="select" name="baseCurrency">
      <?php foreach ($currencies as $c): ?>
        <option value="<?= e($c['code']) ?>" <?= $c['code']===$base?'selected':'' ?>><?= e($c['code'].' — '.$c['name']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <button class="btn btn-primary">Сохранить</button>
</form>
