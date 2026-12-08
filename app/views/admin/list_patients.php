<?php /* app/views/admin/list_patients.php — vars: $patients $success $error
   Search / category filter / pagination / Excel+CSV export are added to the table by assets/js/app.js */ ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-title" style="justify-content:space-between">
    <span>🏥 Registered Patients (<?= count($patients) ?>)</span>
    <span class="flex gap-8 no-print">
      <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/public/admin/add-patient.php">+ Add Patient</a>
      <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/public/admin/patient-export.php">⬇ Export all (CSV)</a>
    </span>
  </div>
  <div class="table-wrap">
    <table data-export-name="patients" data-filter-col="3" data-filter-label="Category">
      <thead>
        <tr><th>Patient ID</th><th>Name</th><th>Email</th><th>Category</th><th>Illness</th><th>Course</th>
            <th>Contact</th><th>Registered</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($patients)): ?>
          <tr><td colspan="9" style="text-align:center;padding:28px;color:#9ca3af">No patients registered yet.</td></tr>
        <?php else: foreach ($patients as $p): ?>
          <tr>
            <td><span class="pill pill-blue"><?= e($p['patient_uid']) ?></span></td>
            <td><strong><?= e(html_entity_decode($p['full_name'], ENT_QUOTES)) ?></strong></td>
            <td style="font-size:12px;color:#6b7280"><?= e($p['email']) ?></td>
            <td><?= e(ucfirst($p['role'])) ?></td>
            <td><?= e($p['illness'] ?: '—') ?></td>
            <td><?= e(html_entity_decode($p['course'] ?? '—', ENT_QUOTES)) ?></td>
            <td><?= e($p['contact_number'] ?? '—') ?></td>
            <td style="font-size:12px;color:#6b7280"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/public/admin/patient-view.php?id=<?= (int)$p['patient_id'] ?>">View</a>
              <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/public/admin/patient-edit.php?id=<?= (int)$p['patient_id'] ?>">Edit</a>
              <form method="POST" action="<?= BASE_URL ?>/public/admin/delete-patient.php" style="display:inline"
                    onsubmit="return confirm('Delete <?= e(addslashes(html_entity_decode($p['full_name'], ENT_QUOTES))) ?> and ALL their appointments, consultations, lab tests and medical reports? This cannot be undone.')">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="patient_id" value="<?= (int)$p['patient_id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
