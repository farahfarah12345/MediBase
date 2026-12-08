<?php /* vars: $adm $updates $canManage $role $base $success $error */
$cond = ['Critical'=>'pill-red','Serious'=>'pill-orange','Stable'=>'pill-blue','Improving'=>'pill-green','Recovered'=>'pill-green']; ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
<div class="card" style="max-width:900px">
  <div class="card-title" style="justify-content:space-between">
    <span>🛏 ADM-<?= (int)$adm['admission_id'] ?> — <?= e($adm['patient_name']) ?>
      <span class="pill <?= $adm['status']==='Admitted'?'pill-orange':'pill-green' ?>"><?= e($adm['status']) ?></span></span>
    <span class="flex gap-8 no-print">
      <a class="btn btn-sm btn-secondary" href="<?= e($base) ?>/admissions.php">← Back</a>
      <?php if ($role !== 'patient'): ?><a class="btn btn-sm btn-outline" href="<?= e($base) ?>/emergency.php?patient_id=<?= (int)$adm['patient_id'] ?>">🆘 Emergency card</a><?php endif; ?>
    </span>
  </div>
  <table style="margin-bottom:16px"><tbody>
    <tr><th style="width:170px">Patient</th><td><?= e($adm['patient_name']) ?> (<?= e($adm['patient_uid']) ?>)</td></tr>
    <tr><th>Type</th><td><?= $adm['admission_type']==='Emergency' ? '🚨 Emergency — '.e($adm['emergency_level']) : 'Regular' ?></td></tr>
    <tr><th>Reason</th><td style="white-space:pre-wrap"><?= e($adm['admission_reason']) ?></td></tr>
    <tr><th>Room</th><td><?= e($adm['room_number'] ?: '—') ?></td></tr>
    <tr><th>Admitted</th><td><?= e(date('d M Y H:i', strtotime($adm['admission_date']))) ?> by <?= e($adm['admitted_by_name']) ?></td></tr>
    <?php if ($adm['discharge_date']): ?>
      <tr><th>Discharged</th><td><?= e(date('d M Y H:i', strtotime($adm['discharge_date']))) ?></td></tr>
      <?php if ($adm['discharge_notes']): ?><tr><th>Discharge notes</th><td style="white-space:pre-wrap"><?= e($adm['discharge_notes']) ?></td></tr><?php endif; ?>
    <?php endif; ?>
  </tbody></table>

  <?php if ($canManage): ?>
  <div class="grid-2 no-print" style="margin-bottom:18px">
    <form method="POST" action="<?= e($base) ?>/admission-update.php" class="card" style="margin:0">
      <div class="card-title">📈 Add recovery update</div>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="admission_id" value="<?= (int)$adm['admission_id'] ?>">
      <div class="form-group"><label>Condition</label><select class="form-control" name="condition_status"><option value="">— Not stated —</option>
        <?php foreach (ADMISSION_CONDITIONS as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Note *</label><textarea class="form-control" name="note" rows="3" required></textarea></div>
      <button class="btn btn-primary btn-sm" type="submit">Save update</button>
    </form>
    <form method="POST" action="<?= e($base) ?>/admission-discharge.php" class="card" style="margin:0"
          onsubmit="return confirm('Discharge this patient? You cannot add recovery updates afterwards.')">
      <div class="card-title">🏁 Discharge</div>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="admission_id" value="<?= (int)$adm['admission_id'] ?>">
      <div class="form-group"><label>Discharge notes</label><textarea class="form-control" name="discharge_notes" rows="4"></textarea></div>
      <button class="btn btn-success btn-sm" type="submit">Discharge patient</button>
    </form>
  </div>
  <?php endif; ?>

  <div class="section-title">Recovery tracking (<?= count($updates) ?>)</div>
  <?php if (!$updates): ?><p class="text-muted">No recovery updates yet.</p>
  <?php else: ?><div class="timeline"><?php foreach ($updates as $u): ?>
    <div class="tl-item"><div class="tl-date"><?= e(date('d M Y H:i', strtotime($u['created_at']))) ?></div>
      <div class="tl-card"><?php if ($u['condition_status']): ?><span class="pill <?= $cond[$u['condition_status']] ?? 'pill-gray' ?>"><?= e($u['condition_status']) ?></span> <?php endif; ?>
        <span style="white-space:pre-wrap"><?= e($u['note']) ?></span>
        <div class="text-muted" style="font-size:12px;margin-top:4px">By <?= e($u['by_name']) ?></div></div></div>
  <?php endforeach; ?></div><?php endif; ?>
</div>
