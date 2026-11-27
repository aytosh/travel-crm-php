<?php $edit = !empty($client); ?>
<div class="page-header">
  <h1><?= $edit ? 'Изменить клиента' : 'Новый клиент' ?></h1>
</div>
<?php if ($err = flash('error')): ?><div class="alert-error"><?= e($err) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(url($edit ? '/clients/' . $client['id'] . '/edit' : '/clients/new')) ?>" class="card max-w-xl stack">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div class="field"><label class="label">Имя *</label><input class="input" name="first_name" required value="<?= e($client['first_name'] ?? '') ?>"></div>
    <div class="field"><label class="label">Фамилия</label><input class="input" name="last_name" value="<?= e($client['last_name'] ?? '') ?>"></div>
  </div>
  <div class="grid-2">
    <div class="field"><label class="label">Телефон *</label><input class="input" name="phone" required value="<?= e($client['phone'] ?? '') ?>"></div>
    <div class="field"><label class="label">Email</label><input class="input" type="email" name="email" value="<?= e($client['email'] ?? '') ?>"></div>
  </div>
  <?php if ($isOwner): ?>
  <div class="field">
    <label class="label">Менеджер</label>
    <select class="select" name="manager_id">
      <option value="">— не назначен —</option>
      <?php foreach ($employees as $e): ?>
        <option value="<?= (int)$e['id'] ?>" <?= ((string)($client['manager_id'] ?? '') === (string)$e['id']) ? 'selected' : '' ?>><?= e($e['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>
  <div class="field"><label class="label">Комментарий</label><textarea class="textarea" name="note"><?= e($client['note'] ?? '') ?></textarea></div>
  <div class="row">
    <button class="btn btn-primary"><?= $edit ? 'Сохранить' : 'Создать' ?></button>
    <a class="btn btn-secondary" href="<?= e(url('/clients')) ?>">Отмена</a>
  </div>
</form>
