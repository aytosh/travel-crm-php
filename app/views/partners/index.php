<div class="page-header">
  <div><h1>Партнёры</h1><p class="sub">Всего: <?= count($partners) ?></p></div>
  <a class="btn btn-primary" href="<?= e(url('/partners/new')) ?>">+ Новый партнёр</a>
</div>
<?php if (!$partners): ?><div class="card muted">Партнёров пока нет</div>
<?php else: ?>
<div class="card table-wrap" style="padding:0">
<table class="table">
<thead><tr><th>Партнёр</th><th>График</th><th>Валюта</th><th>Остаток долга</th></tr></thead>
<tbody>
<?php foreach ($partners as $p): $rem = to_num($p['cost']) - to_num($p['paid']); ?>
<tr>
  <td><a class="link" href="<?= e(url('/partners/'.$p['id'])) ?>"><?= e($p['name']) ?></a>
    <?php if ($p['contact_person']): ?><div class="muted" style="font-size:12px"><?= e($p['contact_person']) ?></div><?php endif; ?>
  </td>
  <td class="muted"><?= e(PARTNER_SCHEDULES[$p['schedule_type']] ?? $p['schedule_type']) ?></td>
  <td><?= e($p['currency']) ?></td>
  <td><?= $rem > 0 ? '<span class="badge badge-amber">'.e(money($rem,$p['currency'])).'</span>' : '<span class="badge badge-green">нет</span>' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
