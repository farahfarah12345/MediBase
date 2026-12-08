<?php /* app/views/reports/list.php — vars: $reports $filters $patients $role $base $success $error */
$isStaff = $role !== 'patient';
$qs = http_build_query(array_filter([
    'report_type' => $filters['report_type'], 'added_role' => $filters['added_role'],
    'patient_id'  => $filters['patient_id'] > 0 && $isStaff ? $filters['patient_id'] : '',
    'q' => $filters['q'],
]));
?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
  <div class="card-title" style="justify-content:space-between">
    <span>📁 <?= $isStaff ? 'Medical Reports' : 'My Medical Reports' ?> (<?= count($reports) ?>)</span>
    <span class="flex gap-8 no-print">
      <?php if ($isStaff): ?>
        <a class="btn btn-sm btn-primary" href="<?= e($base) ?>/medical-report-form.php">+ Add Report</a>
        <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/medical-reports-export.php<?= $qs ? '?'.e($qs) : '' ?>">⬇ Export CSV</a>
      <?php else: ?>
        <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/medical-history.php">🕘 Full medical history</a>
      <?php endif; ?>
    </span>
  </div>

  <?php if ($isStaff): ?>
  <form method="GET" class="no-print" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;align-items:end">
    <div><label class="form-hint">Search</label>
      <input class="form-control" type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, patient, ID"></div>
    <div><label class="form-hint">Patient</label>
      <select class="form-control" name="patient_id"><option value="">All patients</option>
        <?php foreach ($patients as $p): ?>
          <option value="<?= (int)$p['patient_id'] ?>" <?= $filters['patient_id'] == $p['patient_id'] ? 'selected' : '' ?>>
            <?= e($p['full_name']) ?> (<?= e($p['patient_uid']) ?>)</option>
        <?php endforeach; ?></select></div>
    <div><label class="form-hint">Type</label>
      <select class="form-control" name="report_type"><option value="">All types</option>
        <?php foreach (REPORT_TYPES as $t): ?>
          <option <?= $filters['report_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?></select></div>
    <div><label class="form-hint">Added by</label>
      <select class="form-control" name="added_role"><option value="">Anyone</option>
        <?php foreach (['doctor','nurse','admin'] as $r): ?>
          <option value="<?= $r ?>" <?= $filters['added_role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?></select></div>
    <div><button class="btn btn-primary btn-sm" type="submit">Filter</button>
      <a class="btn btn-secondary btn-sm" href="<?= e($base) ?>/medical-reports.php">Reset</a></div>
  </form>
  <?php endif; ?>

  <div class="table-wrap">
    <table data-export-name="medical-reports">
      <thead><tr>
        <th>ID</th><?php if ($isStaff): ?><th>Patient</th><?php endif; ?>
        <th>Type</th><th>Title</th><th>Added by</th><th>Visit date</th><th>File</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php if (!$reports): ?>
        <tr><td colspan="<?= $isStaff ? 8 : 7 ?>" style="text-align:center;padding:28px;color:#9ca3af">No reports found.</td></tr>
      <?php else: foreach ($reports as $r): ?>
        <tr>
          <td>RPT-<?= (int)$r['report_id'] ?></td>
          <?php if ($isStaff): ?>
            <td><strong><?= e($r['patient_name']) ?></strong><br><small class="text-muted"><?= e($r['patient_uid']) ?></small></td>
          <?php endif; ?>
          <td><span class="pill pill-blue"><?= e($r['report_type']) ?></span>
              <?php if ($r['is_private']): ?><span class="pill pill-gray" title="Visible to admin and doctors only">🔒 Private</span><?php endif; ?></td>
          <td><?= e($r['title']) ?></td>
          <td><?= e($r['added_by_name']) ?> <small class="text-muted">(<?= e($r['added_role']) ?>)</small></td>
          <td><?= e(date('d M Y', strtotime($r['visit_date']))) ?></td>
          <td><?= $r['file_upload'] ? '📎 ' . e(strtoupper($r['file_type'])) : '—' ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/medical-report-view.php?id=<?= (int)$r['report_id'] ?>">View</a>
            <a class="btn btn-sm btn-secondary" target="_blank" href="<?= BASE_URL ?>/public/shared/print-report.php?id=<?= (int)$r['report_id'] ?>">🖨</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
