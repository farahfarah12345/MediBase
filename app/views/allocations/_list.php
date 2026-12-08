<?php /* shared history table. vars: $rows $filters $base $showPatient */ ?>
<div class="card">
  <div class="card-title" style="justify-content:space-between"><span>🧴 Distribution history (<?= count($rows) ?>)</span>
    <?php if ($showPatient): ?><a class="btn btn-sm btn-outline no-print" href="<?= e($base) ?>/allocations-export.php?<?= e(http_build_query(array_filter(['q'=>$filters['q'],'from'=>$filters['from'],'to'=>$filters['to']]))) ?>">⬇ Export CSV</a><?php endif; ?></div>
  <?php if ($showPatient): ?>
  <form method="GET" class="no-print" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;align-items:end">
    <div><label class="form-hint">Patient</label><input class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Name or ID"></div>
    <div><label class="form-hint">From</label><input class="form-control" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
    <div><label class="form-hint">To</label><input class="form-control" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
    <div><button class="btn btn-primary btn-sm" type="submit">Filter</button> <a class="btn btn-secondary btn-sm" href="?">Reset</a></div>
  </form><?php endif; ?>
  <div class="table-wrap"><table data-export-name="allocations">
    <thead><tr><th>ID</th><th>Date</th><?php if ($showPatient): ?><th>Patient</th><?php endif; ?><th>Item</th><th>Qty</th><th>Issued by</th><th>Notes</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;padding:24px;color:#9ca3af">No distributions found.</td></tr>
    <?php else: foreach ($rows as $r): ?><tr><td>DST-<?= (int)$r['distribution_id'] ?></td><td><?= e(date('d M Y', strtotime($r['distribution_date']))) ?></td>
      <?php if ($showPatient): ?><td><strong><?= e(html_entity_decode($r['patient_name'], ENT_QUOTES)) ?></strong><br><small class="text-muted"><?= e($r['patient_uid']) ?></small></td><?php endif; ?>
      <td><?= e($r['medicine_name']) ?></td><td><?= (int)$r['quantity_issued'] ?> <?= e($r['unit']) ?></td><td><?= e($r['issued_by_name']) ?></td><td><?= e($r['notes'] ?: '—') ?></td></tr>
    <?php endforeach; endif; ?></tbody></table></div>
</div>
