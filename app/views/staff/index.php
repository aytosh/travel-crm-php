<div class="page-header">
  <div><h1>Сотрудники</h1><p class="sub">Всего аккаунтов: <?= count($users) ?></p></div>
</div>
<?php if (!empty($error)): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if (!empty($ok)): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
<div class="grid-2" style="align-items:start">
  <div class="card table-wrap" style="padding:0">
  <table class="table">
    <thead><tr><th>Имя</th><th>Логин</th><th>Роль</th><th>Продаж</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td class="font-bold"><?= e($u['full_name']) ?></td>
        <td><?= e($u['login']) ?></td>
        <td><?= $u['role']==='owner'?'Владелец':'Сотрудник' ?></td>
        <td><?= (int)$u['sales_count'] ?></td>
        <td><?= (int)$u['active'] ? '<span class="badge badge-green">активен</span>' : '<span class="badge badge-red">блок</span>' ?></td>
        <td>
          <?php if ((string)$u['id'] !== (string)$owner['id']): ?>
          <form method="post" action="<?= e(url('/staff/toggle')) ?>" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="active" value="<?= (int)$u['active'] ? '0' : '1' ?>">
            <button class="btn btn-secondary btn-sm"><?= (int)$u['active'] ? 'Блок' : 'Разблок' ?></button>
          </form>
          <?php endif; ?>
          <details style="display:inline-block;margin-left:4px">
            <summary class="btn btn-secondary btn-sm" style="list-style:none;cursor:pointer">Пароль</summary>
            <form method="post" action="<?= e(url('/staff/password')) ?>" class="row" style="margin-top:6px">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <input class="input" style="width:140px;height:32px" name="password" placeholder="Новый пароль">
              <button class="btn btn-primary btn-sm">OK</button>
            </form>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('/staff')) ?>" class="card stack">
    <?= csrf_field() ?>
    <h3 style="margin:0">Новый сотрудник</h3>
    <div class="field"><label class="label">Имя</label><input class="input" name="full_name" required></div>
    <div class="grid-2">
      <div class="field"><label class="label">Логин</label><input class="input" name="login" required autocomplete="off"></div>
      <div class="field"><label class="label">Пароль</label><input class="input" name="password" required autocomplete="new-password"></div>
    </div>
    <div class="field"><label class="label">Роль</label>
      <select class="select" name="role">
        <option value="employee">Сотрудник</option>
        <option value="owner">Владелец</option>
      </select></div>
    <button class="btn btn-primary">Создать</button>
  </form>
</div>
