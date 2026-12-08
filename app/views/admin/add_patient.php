<?php /* app/views/admin/add_patient.php — vars: $error $success $tempPwd */ ?>
<?php if (!empty($success)): ?>
  <div class="alert alert-success">✅ <?= e($success) ?></div>
  <?php if (!empty($tempPwd)): ?>
    <div class="alert alert-warning">
      🔑 Temporary Password: <strong style="font-size:15px;font-family:monospace"><?= e($tempPwd) ?></strong><br>
      <small>Share this with the patient now — it is not shown again. They will be prompted to update their profile on first login.</small>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card" style="max-width:560px">
  <div class="card-title">🏥 Add Patient Account</div>
  <p class="text-muted mb-16">Admin creates the account with basic info only. The patient completes their full profile (medical history, allergies, etc.) themselves.</p>

  <form method="POST" action="<?= BASE_URL ?>/public/admin/add-patient.php">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-group">
      <label>Full Name</label>
      <input type="text" name="full_name" class="form-control" placeholder="Patient's full name">
    </div>
    <div class="form-group">
      <label>Email *</label>
      <input type="email" name="email" class="form-control" required placeholder="patient@uni.edu">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Patient category *</label>
        <select name="role" class="form-control" required>
          <?php foreach (PATIENT_ROLES as $r): ?><option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Known illness (optional)</label>
        <input type="text" name="illness" class="form-control" maxlength="250" placeholder="e.g. Asthma">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Course / Department</label>
        <input type="text" name="course" class="form-control" placeholder="e.g. BSc Computer Science">
      </div>
      <div class="form-group">
        <label>Year Level</label>
        <select name="year_level" class="form-control">
          <option value="">— Select —</option>
          <option>Year 1</option><option>Year 2</option><option>Year 3</option>
          <option>Year 4</option><option>Year 5</option><option>Graduate</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label>Contact Number</label>
      <input type="text" name="contact_number" class="form-control" placeholder="+880...">
    </div>
    <div class="alert alert-info" style="font-size:12px">
      ℹ️ A temporary password will be generated. The patient must update their full profile including medical history and allergies themselves.
    </div>
    <button type="submit" class="btn btn-primary btn-block">Create Patient Account</button>
  </form>
</div>
