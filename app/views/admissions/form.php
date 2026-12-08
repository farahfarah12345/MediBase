<?php /* vars: $patients $preselect $consultations $type $role $base $error */
$emerg = $type === 'Emergency'; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
<div class="card" style="max-width:720px">
  <div class="card-title"><?= $emerg ? '🚨 Emergency admission' : '🛏 Admit patient' ?></div>
  <form method="POST" action="<?= e($base) ?>/admission-save.php">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-group"><label>Patient *</label>
      <select class="form-control" name="patient_id" required onchange="if(this.value)location='?type=<?= e($type) ?>&patient_id='+this.value">
        <option value="">— Select patient —</option>
        <?php foreach ($patients as $p): ?><option value="<?= (int)$p['patient_id'] ?>" <?= $preselect==(int)$p['patient_id']?'selected':'' ?>>
          <?= e($p['full_name']) ?> (<?= e($p['patient_uid']) ?>)</option><?php endforeach; ?></select></div>
    <div class="form-row">
      <div class="form-group"><label>Admission type *</label>
        <select class="form-control" name="admission_type" id="admType" onchange="document.getElementById('lvlBox').style.display=this.value==='Emergency'?'':'none'">
          <option <?= !$emerg?'selected':'' ?>>Regular</option><option <?= $emerg?'selected':'' ?>>Emergency</option></select></div>
      <div class="form-group" id="lvlBox" style="<?= $emerg?'':'display:none' ?>"><label>Emergency level *</label>
        <select class="form-control" name="emergency_level"><option value="">— Select —</option>
          <?php foreach (ADMISSION_LEVELS as $l): ?><option <?= $l==='High'&&$emerg?'selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-group"><label>Reason for admission *</label>
      <textarea class="form-control" name="admission_reason" rows="3" required></textarea></div>
    <div class="form-row">
      <div class="form-group"><label>Room / bed number</label><input class="form-control" name="room_number" maxlength="20" placeholder="e.g. R-04"></div>
      <div class="form-group"><label>Linked consultation (optional)</label>
        <select class="form-control" name="consultation_id"><option value="">— None —</option>
          <?php foreach ($consultations as $c): ?><option value="<?= (int)$c['consultation_id'] ?>">
            <?= e(date('d M Y', strtotime($c['consultation_date']))) ?> — <?= e(mb_strimwidth((string)$c['diagnosis'], 0, 40, '…')) ?></option><?php endforeach; ?></select>
        <?php if (!$preselect): ?><span class="form-hint">Select a patient first to link a consultation.</span><?php endif; ?></div>
    </div>
    <button class="btn <?= $emerg ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $emerg ? 'Admit now' : 'Admit patient' ?></button>
    <a class="btn btn-secondary" href="<?= e($base) ?>/admissions.php">Cancel</a>
  </form>
</div>
