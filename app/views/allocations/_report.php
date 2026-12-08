<?php /* shared: this-month cards + 6-month report. vars: $summary $monthly $limit */ ?>
<div class="stat-grid" style="margin-bottom:20px">
  <div class="stat-card blue"><div class="num"><?= (int)$summary['issued'] ?></div><div class="lbl">Units issued this month</div></div>
  <div class="stat-card green"><div class="num"><?= (int)$summary['patients'] ?></div><div class="lbl">Patients served</div></div>
  <div class="stat-card orange"><div class="num"><?= (int)$summary['transactions'] ?></div><div class="lbl">Distributions</div></div>
  <div class="stat-card purple"><div class="num"><?= (int)$summary['stock'] ?></div><div class="lbl">Stock left</div></div>
</div>
<div class="card" style="margin-bottom:20px">
  <div class="card-title">📊 Monthly allocation report <small class="text-muted">(limit: <?= (int)$limit ?> per patient per month)</small></div>
  <div class="table-wrap"><table data-no-enhance><thead><tr><th>Month</th><th>Patients served</th><th>Units issued</th></tr></thead><tbody>
  <?php foreach ($monthly as $m): ?><tr><td><?= e($m['month']) ?></td><td><?= (int)$m['patients'] ?></td><td><?= (int)$m['issued'] ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
