<div class="page-header">
  <div>
    <h1>Клиенты</h1>
    <p class="sub">Всего: <?= count($clients) ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('/clients/new')) ?>">+ Новый клиент</a>
</div>

<form method="get" action="<?= e(url('/clients')) ?>" class="row mb-4" style="max-width:420px">
  <input class="input" name="q" placeholder="Поиск по имени, телефону, email" value="<?= e($q) ?>">
  <button class="btn btn-secondary">Найти</button>
</form>

<?php if (!$clients): ?>
  <div class="card muted">Клиенты не найдены</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
  <table class="table">
    <thead><tr><th>Клиент</th><th>Телефон</th><th>Менеджер</th><th>Покупки</th><th>Долг</th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c):
      $debt = to_num($c['total_sell']) - to_num($c['total_paid']); ?>
      <tr>
        <td><a class="link" href="<?= e(url('/clients/' . $c['id'])) ?>"><?= e(trim($c['first_name'] . ' ' . ($c['last_name'] ?? ''))) ?></a></td>
        <td><?= e($c['phone']) ?></td>
        <td class="muted"><?= e($c['manager_name'] ?? '—') ?></td>
        <td><?= e(money($c['total_sell'])) ?></td>
        <td><?= $debt > 0 ? '<span class="badge badge-red">' . e(money($debt)) . '</span>' : '<span class="badge badge-green">нет</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
