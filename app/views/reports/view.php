<?php /* app/views/reports/view.php — vars: $report $canEdit $role $base $success $error */ ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card" style="max-width:860px">
  <div class="card-title" style="justify-content:space-between">
    <span>📁 RPT-<?= (int)$report['report_id'] ?> — <?= e($report['title']) ?></span>
    <span class="flex gap-8 no-print">
      <a class="btn btn-sm btn-secondary" href="<?= e($base) ?>/medical-reports.php">← Back</a>
      <a class="btn btn-sm btn-outline" target="_blank"
         href="<?= BASE_URL ?>/public/shared/print-report.php?id=<?= (int)$report['report_id'] ?>">🖨 Print</a>
      <?php if ($role !== 'patient'): ?>
        <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/patient-history.php?patient_id=<?= (int)$report['patient_id'] ?>">🕘 Full history</a>
      <?php endif; ?>
      <?php if ($canEdit): ?>
        <a class="btn btn-sm btn-primary" href="<?= e($base) ?>/medical-report-form.php?id=<?= (int)$report['report_id'] ?>">Edit</a>
        <form method="POST" action="<?= e($base) ?>/medical-report-delete.php" style="display:inline"
              onsubmit="return confirm('Delete this report permanently? This cannot be undone.')">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="report_id" value="<?= (int)$report['report_id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      <?php endif; ?>
    </span>
  </div>

  <table style="margin-bottom:16px"><tbody>
    <tr><th style="width:160px">Patient</th><td><?= e($report['patient_name']) ?> (<?= e($report['patient_uid']) ?>)</td></tr>
    <tr><th>Type</th><td><span class="pill pill-blue"><?= e($report['report_type']) ?></span>
        <?php if ($report['is_private']): ?> <span class="pill pill-gray">🔒 Private</span><?php endif; ?></td></tr>
    <tr><th>Visit date</th><td><?= e(date('d M Y', strtotime($report['visit_date']))) ?></td></tr>
    <tr><th>Added by</th><td><?= e($report['added_by_name']) ?> (<?= e($report['added_role']) ?>) on <?= e(date('d M Y H:i', strtotime($report['created_at']))) ?></td></tr>
  </tbody></table>

  <?php foreach (['description'=>'Description','symptoms'=>'Symptoms','doctor_notes'=>'Doctor notes','nurse_notes'=>'Nurse notes'] as $k => $label):
        if (empty($report[$k])) continue; ?>
    <div class="section-title"><?= $label ?></div>
    <p style="white-space:pre-wrap;margin-bottom:14px"><?= e($report[$k]) ?></p>
  <?php endforeach; ?>

  <?php if ($report['file_upload']):
        $fileUrl = BASE_URL . '/public/shared/download-report-file.php?id=' . (int)$report['report_id']; ?>
    <div class="section-title">Attachment (<?= e(strtoupper($report['file_type'])) ?>)</div>
    <?php if (in_array($report['file_type'], ['jpg','png'], true)): ?>
      <a href="<?= $fileUrl ?>" target="_blank"><img src="<?= $fileUrl ?>" alt="Report attachment"
         style="max-width:100%;max-height:480px;border:1px solid var(--border);border-radius:8px"></a>
    <?php else: ?>
      <a class="btn btn-outline" target="_blank" href="<?= $fileUrl ?>">📎 Open PDF</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
