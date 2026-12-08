<?php /* app/views/admin/view_patient.php — vars: $patient $allergies $appts $reports */
$dec = fn($v) => e(html_entity_decode((string)($v ?? ''), ENT_QUOTES)); ?>
<div class="card" style="max-width:980px">
  <div class="card-title" style="justify-content:space-between">
    <span>🏥 <?= $dec($patient['full_name']) ?> <span class="pill pill-blue"><?= e($patient['patient_uid']) ?></span></span>
    <span class="flex gap-8 no-print">
      <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/public/admin/patients.php">← Patients</a>
      <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/public/admin/patient-edit.php?id=<?= (int)$patient['patient_id'] ?>">Edit</a>
      <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/public/admin/patient-history.php?patient_id=<?= (int)$patient['patient_id'] ?>">🕘 Full history</a>
      <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/public/admin/medical-report-form.php?patient_id=<?= (int)$patient['patient_id'] ?>">+ Report</a>
    </span>
  </div>
  <div class="form-row-3 mb-16">
    <div><span class="section-title">Category</span><?= e(ucfirst($patient['role'])) ?></div>
    <div><span class="section-title">Email</span><?= e($patient['email']) ?></div>
    <div><span class="section-title">Contact</span><?= e($patient['contact_number'] ?: '—') ?></div>
    <div><span class="section-title">Gender / Age</span><?= e(($patient['gender'] ?: '—') . ' / ' . ageFromDob($patient['date_of_birth'])) ?></div>
    <div><span class="section-title">Blood group</span><?= e($patient['blood_group'] ?: '—') ?></div>
    <div><span class="section-title">Known illness</span><?= e($patient['illness'] ?: '—') ?></div>
    <div><span class="section-title">Course / Year</span><?= $dec($patient['course'] ?: '—') ?> / <?= $dec($patient['year_level'] ?: '—') ?></div>
    <div><span class="section-title">Emergency contact</span><?= $dec($patient['emergency_contact_name'] ?: '—') ?> <?= e($patient['emergency_contact_phone'] ?? '') ?></div>
    <div><span class="section-title">Registered</span><?= e(date('d M Y', strtotime($patient['created_at']))) ?></div>
  </div>
  <?php if ($patient['medical_history']): ?>
    <div class="section-title">Medical history (self-reported)</div>
    <p style="white-space:pre-wrap;margin-bottom:14px"><?= $dec($patient['medical_history']) ?></p>
  <?php endif; ?>
  <?php if ($allergies): ?>
    <div class="section-title">Allergies</div>
    <p style="margin-bottom:14px"><?php foreach ($allergies as $a): ?>
      <span class="pill pill-red"><?= e($a['name']) ?> (<?= e($a['level']) ?>)</span> <?php endforeach; ?></p>
  <?php endif; ?>
</div>

<div class="card mt-24" style="max-width:980px">
  <div class="card-title">📁 Medical reports (<?= count($reports) ?>)</div>
  <div class="table-wrap"><table data-export-name="patient-reports">
    <thead><tr><th>ID</th><th>Type</th><th>Title</th><th>Added by</th><th>Visit</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$reports): ?><tr><td colspan="6" style="text-align:center;padding:18px;color:#9ca3af">No reports yet.</td></tr>
    <?php else: foreach ($reports as $r): ?>
      <tr><td>RPT-<?= (int)$r['report_id'] ?></td><td><?= e($r['report_type']) ?><?= $r['is_private'] ? ' 🔒' : '' ?></td>
          <td><?= e($r['title']) ?></td><td><?= e($r['added_by_name']) ?></td>
          <td><?= e(date('d M Y', strtotime($r['visit_date']))) ?></td>
          <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/public/admin/medical-report-view.php?id=<?= (int)$r['report_id'] ?>">View</a></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
</div>

<div class="card mt-24" style="max-width:980px">
  <div class="card-title">📅 Appointments (<?= count($appts) ?>)</div>
  <div class="table-wrap"><table data-export-name="patient-appointments">
    <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th><th>Reason</th></tr></thead>
    <tbody>
    <?php if (!$appts): ?><tr><td colspan="5" style="text-align:center;padding:18px;color:#9ca3af">No appointments.</td></tr>
    <?php else: foreach ($appts as $a): ?>
      <tr><td><?= e($a['appointment_date']) ?></td><td><?= e(substr($a['appointment_time'],0,5)) ?></td>
          <td><?= e($a['doctor_name'] ?? '—') ?></td><td><?= e($a['status']) ?></td><td><?= $dec($a['reason']) ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
</div>
