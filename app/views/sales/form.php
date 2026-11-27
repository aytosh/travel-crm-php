<div class="page-header"><h1>Новая продажа</h1></div>
<?php if (!empty($error)): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('/sales/new')) ?>" class="card max-w-2xl stack">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div class="field">
      <label class="label">Клиент *</label>
      <select class="select" name="client_id" required>
        <option value="">— выберите —</option>
        <?php foreach ($clients as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $defaultClientId === (string)$c['id'] ? 'selected' : '' ?>>
            <?= e(trim($c['first_name'].' '.($c['last_name']??'').' · '.$c['phone'])) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label class="label">Страна *</label><input class="input" name="country" required></div>
  </div>
  <div class="field"><label class="label">Название тура *</label><input class="input" name="tour_name" required></div>
  <div class="grid-3">
    <div class="field"><label class="label">Дата продажи</label><input class="input" type="date" name="sale_date" value="<?= e(date('Y-m-d')) ?>"></div>
    <div class="field"><label class="label">Дата поездки</label><input class="input" type="date" name="trip_date"></div>
    <div class="field"><label class="label">Туристов</label><input class="input" type="number" min="1" name="tourists_count" value="1"></div>
  </div>
  <div class="grid-3">
    <div class="field"><label class="label">Стоимость для клиента *</label><input class="input" type="number" step="0.01" name="sell_price" required></div>
    <div class="field"><label class="label">Закупочная</label><input class="input" type="number" step="0.01" name="cost_price" value="0"></div>
    <div class="field">
      <label class="label">Валюта</label>
      <select class="select" name="currency">
        <?php foreach ($currencies as $cur): ?>
          <option value="<?= e($cur['code']) ?>" <?= $cur['code']===$base?'selected':'' ?>><?= e($cur['code'].' — '.$cur['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="grid-2">
    <div class="field">
      <label class="label">Партнёр</label>
      <select class="select" name="partner_id">
        <option value="">— без партнёра —</option>
        <?php foreach ($partners as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php if ($isOwner): ?>
    <div class="field">
      <label class="label">Продавец</label>
      <select class="select" name="seller_id">
        <?php foreach ($employees as $e): ?>
          <option value="<?= (int)$e['id'] ?>" <?= (string)$e['id']===(string)$user['id']?'selected':'' ?>><?= e($e['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
  </div>
  <div class="field"><label class="label">Комментарий</label><textarea class="textarea" name="comment"></textarea></div>
  <div class="row">
    <button class="btn btn-primary">Создать продажу</button>
    <a class="btn btn-secondary" href="<?= e(url('/sales')) ?>">Отмена</a>
  </div>
</form>
