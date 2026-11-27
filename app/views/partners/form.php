<div class="page-header"><h1>Новый партнёр</h1></div>
<?php if (!empty($error)): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/partners/new')) ?>" class="card max-w-2xl stack">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div class="field"><label class="label">Название *</label><input class="input" name="name" required></div>
    <div class="field"><label class="label">Контактное лицо</label><input class="input" name="contact_person"></div>
  </div>
  <div class="grid-2">
    <div class="field"><label class="label">Телефон</label><input class="input" name="phone"></div>
    <div class="field"><label class="label">Email</label><input class="input" type="email" name="email"></div>
  </div>
  <div class="grid-2">
    <div class="field"><label class="label">Валюта</label>
      <select class="select" name="currency">
        <?php foreach ($currencies as $c): ?><option value="<?= e($c['code']) ?>"><?= e($c['code'].' — '.$c['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label class="label">График оплаты</label>
      <select class="select" name="schedule_type">
        <?php foreach (PARTNER_SCHEDULES as $k=>$v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
  </div>
  <div class="field"><label class="label">Параметр графика</label><input class="input" name="schedule_value" placeholder="дни / дата"></div>
  <div class="field"><label class="label">Условия</label><textarea class="textarea" name="terms"></textarea></div>
  <div class="row"><button class="btn btn-primary">Сохранить</button><a class="btn btn-secondary" href="<?= e(url('/partners')) ?>">Отмена</a></div>
</form>
