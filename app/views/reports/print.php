<?php
/* app/views/reports/print.php — standalone printable page.
   vars: $title $p(patient) $report|null $timeline $user $roleName */
$kindFields = ['description'=>'Description','symptoms'=>'Symptoms','doctor_notes'=>'Doctor notes','nurse_notes'=>'Nurse notes'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<title><?= e($title) ?> — <?= e(CLINIC_NAME) ?></title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:24px;font-size:13px;line-height:1.5}
  .sheet{max-width:820px;margin:0 auto}
  .ph{display:flex;gap:16px;align-items:center;border-bottom:3px solid #0d6efd;padding-bottom:12px;margin-bottom:16px}
  .ph .logo{font-size:44px}.ph h1{margin:0;font-size:20px}.ph p{margin:2px 0;color:#444;font-size:12px}
  h2{font-size:15px;margin:18px 0 6px;border-bottom:1px solid #ccc;padding-bottom:3px}
  table{border-collapse:collapse;width:100%;margin-bottom:10px}
  td,th{border:1px solid #ccc;padding:5px 8px;text-align:left;vertical-align:top}th{background:#f3f4f6;width:150px}
  .item{border:1px solid #ccc;border-left:4px solid #0d6efd;padding:8px 10px;margin-bottom:8px;page-break-inside:avoid}
  .item .k{font-weight:bold}.pre{white-space:pre-wrap}
  .pf{display:flex;justify-content:space-between;align-items:flex-end;margin-top:36px;font-size:12px;gap:20px}
  .sig{border-top:1px solid #666;padding-top:6px;min-width:220px;text-align:center}
  .bar{margin-bottom:14px}.bar button{padding:8px 16px;font-size:14px;cursor:pointer}
  @media print{.bar{display:none}body{padding:0}@page{margin:1.5cm}}
</style></head><body><div class="sheet">
<div class="bar"><button onclick="window.print()">🖨 Print / Save as PDF</button></div>

<div class="ph"><div class="logo">🏥</div><div>
  <h1><?= e(CLINIC_NAME) ?></h1>
  <p><?= e(CLINIC_CONTACT) ?></p>
  <p><strong><?= e($title) ?></strong> | Generated: <?= date('d M Y, H:i') ?></p>
</div></div>

<h2>Patient</h2>
<table>
  <tr><th>Name</th><td><?= e($p['full_name']) ?></td><th>Patient ID</th><td><?= e($p['patient_uid']) ?></td></tr>
  <tr><th>Category</th><td><?= e(ucfirst($p['role'] ?? 'student')) ?></td><th>Blood group</th><td><?= e($p['blood_group'] ?: '—') ?></td></tr>
  <tr><th>Gender / Age</th><td><?= e(($p['gender'] ?? '—') . ' / ' . ageFromDob($p['date_of_birth'] ?? null)) ?></td>
      <th>Known illness</th><td><?= e($p['illness'] ?: '—') ?></td></tr>
</table>

<?php if ($report): ?>
  <h2>RPT-<?= (int)$report['report_id'] ?> — <?= e($report['title']) ?></h2>
  <table>
    <tr><th>Type</th><td><?= e($report['report_type']) ?><?= $report['is_private'] ? ' (private)' : '' ?></td>
        <th>Visit date</th><td><?= e(date('d M Y', strtotime($report['visit_date']))) ?></td></tr>
    <tr><th>Added by</th><td colspan="3"><?= e($report['added_by_name']) ?> (<?= e($report['added_role']) ?>)</td></tr>
  </table>
  <?php foreach ($kindFields as $k => $label): if (empty($report[$k])) continue; ?>
    <h2><?= $label ?></h2><div class="pre"><?= e($report[$k]) ?></div>
  <?php endforeach; ?>
  <?php if ($report['file_upload']): ?><p><em>An attachment (<?= e(strtoupper($report['file_type'])) ?>) is stored with this report in the system.</em></p><?php endif; ?>
<?php else: ?>
  <h2>History (<?= count($timeline) ?> entries)</h2>
  <?php if (!$timeline): ?><p>No history recorded.</p><?php endif; ?>
  <?php foreach ($timeline as $it): ?>
    <div class="item">
      <span class="k"><?= e($it['date'] ? date('d M Y', strtotime($it['date'])) : '—') ?></span> —
      <strong><?= e($it['kind']) ?><?= $it['sub'] ? ' · ' . e($it['sub']) : '' ?>:</strong> <?= e($it['title']) ?>
      <?php foreach ($it['body'] as $label => $text): ?>
        <div><span class="k"><?= e($label) ?>:</span> <span class="pre"><?= e($text) ?></span></div>
      <?php endforeach; ?>
      <div style="color:#555;font-size:11px">By <?= e($it['by']) ?></div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="pf">
  <div><div>Generated: <?= date('d M Y, H:i:s') ?></div>
       <div>By: <?= e($user['full_name'] ?: $user['email']) ?> (<?= e(ucfirst($roleName)) ?>)</div></div>
  <div class="sig">Authorized Signature<br><small>Clinic Director / Medical Officer</small></div>
  <div style="text-align:right"><?= e(CLINIC_NAME) ?><br>Confidential medical record</div>
</div>
</div></body></html>
