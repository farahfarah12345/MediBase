<?php /* app/views/admin/edit_patient.php — vars: $patient $error */
$dec = fn($v) => e(html_entity_decode((string)($v ?? ''), ENT_QUOTES)); // round-trips with postStr() on save
?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card" style="max-width:640px">
  <div class="card-title">✏️ Edit Patient <span class="pill pill-blue"><?= e($patient['patient_uid']) ?></span></div>
  <form method="POST" action="<?= BASE_URL ?>/public/admin/patient-edit.php?id=<?= (int)$patient['patient_id'] ?>">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="patient_id" value="<?= (int)$patient['patient_id'] ?>">
    <div class="form-group"><label>Full name *</label>
      <input class="form-control" type="text" name="full_name" required value="<?= $dec($patient['full_name']) ?>"></div>
    <div class="form-group"><label>Email (login — cannot be changed here)</label>
      <input class="form-control" disabled value="<?= e($patient['email']) ?>"></div>
    <div class="form-row">
      <div class="form-group"><label>Category</label>
        <select class="form-control" name="role">
          <?php foreach (PATIENT_ROLES as $r): ?>
            <option value="<?= e($r) ?>" <?= $patient['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
          <?php endforeach; ?></select></div>
      <div class="form-group"><label>Blood group</label>
        <select class="form-control" name="blood_group"><option value="">—</option>
          <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
            <option <?= ($patient['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
          <?php endforeach; ?></select></div>
    </div>
    <div class="form-group"><label>Known illness</label>
      <input class="form-control" type="text" name="illness" maxlength="250" value="<?= e($patient['illness'] ?? '') ?>"></div>
    <div class="form-row">
      <div class="form-group"><label>Course / Department</label>
        <input class="form-control" type="text" name="course" value="<?= $dec($patient['course']) ?>"></div>
      <div class="form-group"><label>Year level</label>
        <input class="form-control" type="text" name="year_level" value="<?= $dec($patient['year_level']) ?>"></div>
    </div>
    <div class="form-group"><label>Contact number</label>
      <input class="form-control" type="text" name="contact_number" value="<?= $dec($patient['contact_number']) ?>"></div>
    <div class="form-group"><label>Medical history</label>
      <textarea class="form-control" name="medical_history" rows="4"><?= $dec($patient['medical_history']) ?></textarea></div>
    <button class="btn btn-primary" type="submit">Save changes</button>
    <a class="btn btn-secondary" href="<?= BASE_URL ?>/public/admin/patient-view.php?id=<?= (int)$patient['patient_id'] ?>">Cancel</a>
  </form>
</div>
