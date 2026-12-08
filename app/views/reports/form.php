<?php /* app/views/reports/form.php — vars: $report(null|array) $patients $preselect $role $base $error $success */
$editing = (bool)$report;
$v = fn(string $k, $default = '') => e($report[$k] ?? $default);
$pid = $editing ? (int)$report['patient_id'] : (int)$preselect;
?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card" style="max-width:820px">
  <div class="card-title">📁 <?= $editing ? 'Edit Medical Report RPT-' . (int)$report['report_id'] : 'Add Medical Report' ?></div>
  <form method="POST" action="<?= e($base) ?>/medical-report-save.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <?php if ($editing): ?><input type="hidden" name="report_id" value="<?= (int)$report['report_id'] ?>"><?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label>Patient *</label>
        <?php if ($editing): ?>
          <input class="form-control" disabled value="<?= e($report['patient_name']) ?> (<?= e($report['patient_uid']) ?>)">
        <?php else: ?>
          <select class="form-control" name="patient_id" required>
            <option value="">— Select patient —</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= (int)$p['patient_id'] ?>" <?= $pid === (int)$p['patient_id'] ? 'selected' : '' ?>>
                <?= e($p['full_name']) ?> (<?= e($p['patient_uid']) ?>)</option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label>Report type *</label>
        <select class="form-control" name="report_type" required>
          <?php foreach (REPORT_TYPES as $t): ?>
            <option <?= ($report['report_type'] ?? 'Diagnosis') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group"><label>Title *</label>
        <input class="form-control" type="text" name="title" maxlength="250" required value="<?= $v('title') ?>"></div>
      <div class="form-group"><label>Visit date *</label>
        <input class="form-control" type="date" name="visit_date" required max="<?= date('Y-m-d') ?>"
               value="<?= $v('visit_date', date('Y-m-d')) ?>"></div>
    </div>

    <div class="form-group"><label>Description</label>
      <textarea class="form-control" name="description" rows="3"><?= $v('description') ?></textarea></div>
    <div class="form-group"><label>Symptoms</label>
      <textarea class="form-control" name="symptoms" rows="2"><?= $v('symptoms') ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label>Doctor notes</label>
        <textarea class="form-control" name="doctor_notes" rows="3"><?= $v('doctor_notes') ?></textarea></div>
      <div class="form-group"><label>Nurse notes</label>
        <textarea class="form-control" name="nurse_notes" rows="3"><?= $v('nurse_notes') ?></textarea></div>
    </div>

    <div class="form-group">
      <label>Attach file (PDF, JPG or PNG, max 5 MB)</label>
      <input class="form-control" type="file" name="file_upload" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
      <?php if ($editing && $report['file_upload']): ?>
        <span class="form-hint">Current file: <?= e(strtoupper($report['file_type'])) ?> — uploading a new one replaces it.</span>
      <?php endif; ?>
    </div>

    <?php if (in_array($role, ['admin','doctor'], true)): ?>
    <div class="form-group">
      <label style="display:flex;gap:8px;align-items:center;font-weight:500">
        <input type="checkbox" name="is_private" value="1" <?= !empty($report['is_private']) ? 'checked' : '' ?>>
        🔒 Private — visible to admin and doctors only (hidden from nurses and the patient)
      </label>
    </div>
    <?php endif; ?>

    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add report' ?></button>
    <a class="btn btn-secondary" href="<?= e($base) ?>/medical-reports.php">Cancel</a>
  </form>
</div>
