<?php /* vars: $admissions $filters $role $base $success $error */
$isStaff = $role !== 'patient'; $clin = in_array($role, ['doctor','nurse'], true);
$lvlPill = ['Low'=>'pill-green','Medium'=>'pill-yellow','High'=>'pill-orange','Critical'=>'pill-red'];
?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
<div class="card">
  <div class="card-title" style="justify-content:space-between">
    <span>🛏 <?= $isStaff ? 'Admissions' : 'My Admissions' ?> (<?= count($admissions) ?>)</span>
    <span class="flex gap-8 no-print">
      <?php if ($clin): ?>
        <a class="btn btn-sm btn-primary" href="<?= e($base) ?>/admission-form.php">+ Admit patient</a>
        <a class="btn btn-sm btn-danger" href="<?= e($base) ?>/admission-form.php?type=Emergency">🚨 Emergency admission</a>
      <?php endif; ?>
      <?php if ($isStaff): ?>
        <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/emergency.php">🆘 Emergency access</a>
        <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/admissions-export.php?<?= e(http_build_query(array_filter(['status'=>$filters['status'],'type'=>$filters['type'],'q'=>$filters['q']]))) ?>">⬇ Export CSV</a>
      <?php endif; ?>
    </span>
  </div>
  <?php if ($isStaff): ?>
  <form method="GET" class="no-print" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;align-items:end">
    <div><label class="form-hint">Search</label><input class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Patient, ID, room"></div>
    <div><label class="form-hint">Status</label><select class="form-control" name="status"><option value="">All</option>
      <?php foreach (['Admitted','Discharged'] as $s): ?><option <?= $filters['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div><label class="form-hint">Type</label><select class="form-control" name="type"><option value="">All</option>
      <?php foreach (['Regular','Emergency'] as $s): ?><option <?= $filters['type']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div><button class="btn btn-primary btn-sm" type="submit">Filter</button>
         <a class="btn btn-secondary btn-sm" href="<?= e($base) ?>/admissions.php">Reset</a></div>
  </form>
  <?php endif; ?>
  <div class="table-wrap"><table data-export-name="admissions">
    <thead><tr><th>ID</th><?php if ($isStaff): ?><th>Patient</th><?php endif; ?><th>Type</th><th>Reason</th><th>Room</th>
      <th>Admitted</th><th>Discharged</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$admissions): ?><tr><td colspan="<?= $isStaff ? 9 : 8 ?>" style="text-align:center;padding:28px;color:#9ca3af">No admissions found.</td></tr>
    <?php else: foreach ($admissions as $a): ?>
      <tr>
        <td>ADM-<?= (int)$a['admission_id'] ?></td>
        <?php if ($isStaff): ?><td><strong><?= e($a['patient_name']) ?></strong><br><small class="text-muted"><?= e($a['patient_uid']) ?></small></td><?php endif; ?>
        <td><?= $a['admission_type']==='Emergency' ? '<span class="pill '.($lvlPill[$a['emergency_level']] ?? 'pill-red').'">🚨 Emergency · '.e($a['emergency_level']).'</span>' : '<span class="pill pill-blue">Regular</span>' ?></td>
        <td><?= e(mb_strimwidth($a['admission_reason'], 0, 70, '…')) ?></td>
        <td><?= e($a['room_number'] ?: '—') ?></td>
        <td><?= e(date('d M Y H:i', strtotime($a['admission_date']))) ?></td>
        <td><?= $a['discharge_date'] ? e(date('d M Y H:i', strtotime($a['discharge_date']))) : '—' ?></td>
        <td><span class="pill <?= $a['status']==='Admitted' ? 'pill-orange' : 'pill-green' ?>"><?= e($a['status']) ?></span></td>
        <td><a class="btn btn-sm btn-outline" href="<?= e($base) ?>/admission-view.php?id=<?= (int)$a['admission_id'] ?>">View</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
</div>
