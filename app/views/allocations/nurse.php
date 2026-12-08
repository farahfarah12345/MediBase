<?php /* vars: $rows $filters $summary $monthly $limit $patients $items $preselect $remainingFor $base $success $error */ $showPatient = true; ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card" style="max-width:720px;margin-bottom:20px">
  <div class="card-title">🧴 Issue item (e.g. sanitary pads)</div>
  <form method="POST" action="<?= e($base) ?>/allocation-issue.php">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-group"><label>Patient *</label>
      <select class="form-control" name="patient_id" required onchange="location='?patient_id='+this.value"><option value="">— Select patient —</option>
      <?php foreach ($patients as $p): ?><option value="<?= (int)$p['patient_id'] ?>" <?= $preselect==(int)$p['patient_id']?'selected':'' ?>><?= e($p['full_name']) ?> (<?= e($p['patient_uid']) ?>)</option><?php endforeach; ?></select>
      <?php if ($remainingFor !== null): ?><span class="form-hint">Allowance left this month: <strong><?= (int)$remainingFor ?></strong> of <?= (int)$limit ?></span><?php endif; ?></div>
    <div class="form-row">
      <div class="form-group"><label>Item *</label><select class="form-control" name="medicine_id" required>
        <?php foreach ($items as $i): ?><option value="<?= (int)$i['medicine_id'] ?>"><?= e($i['medicine_name']) ?> — stock <?= (int)$i['quantity'] ?> <?= e($i['unit']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Quantity *</label><input class="form-control" type="number" name="quantity_issued" min="1" max="<?= (int)$limit ?>" value="1" required></div>
    </div>
    <div class="form-group"><label>Notes</label><input class="form-control" name="notes" maxlength="250"></div>
    <button class="btn btn-primary" type="submit">Issue</button>
  </form>
</div>
<?php include __DIR__ . '/_report.php'; include __DIR__ . '/_list.php'; ?>
