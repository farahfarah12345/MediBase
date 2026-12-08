<?php /* app/views/reports/history.php — vars: $patient $timeline $role $base */
$kindColor = ['Report'=>'pill-blue','Consultation'=>'pill-green','Lab Test'=>'pill-purple','Follow-up'=>'pill-orange'];
?>
<div class="card" style="max-width:900px">
  <div class="card-title" style="justify-content:space-between">
    <span>🕘 Medical history — <?= e($patient['full_name']) ?> (<?= e($patient['patient_uid']) ?>)</span>
    <span class="flex gap-8 no-print">
      <a class="btn btn-sm btn-secondary" href="<?= e($base) ?>/medical-reports.php">← Reports</a>
      <?php if ($role !== 'patient'): ?>
        <a class="btn btn-sm btn-primary" href="<?= e($base) ?>/medical-report-form.php?patient_id=<?= (int)$patient['patient_id'] ?>">+ Add report</a>
      <?php endif; ?>
      <a class="btn btn-sm btn-outline" target="_blank"
         href="<?= BASE_URL ?>/public/shared/print-report.php?<?= $role === 'patient' ? 'history=1' : 'patient_id=' . (int)$patient['patient_id'] ?>">🖨 Print history</a>
    </span>
  </div>
  <p class="text-muted mb-16">
    <?= e(ucfirst($patient['role'] ?? 'student')) ?>
    <?php if (!empty($patient['blood_group'])): ?> · Blood group <?= e($patient['blood_group']) ?><?php endif; ?>
    <?php if (!empty($patient['illness'])): ?> · Known illness: <?= e($patient['illness']) ?><?php endif; ?>
  </p>

  <?php if (!$timeline): ?>
    <p class="text-muted text-center" style="padding:24px 0">No history recorded yet.</p>
  <?php else: ?>
  <div class="timeline">
    <?php foreach ($timeline as $it): ?>
      <div class="tl-item">
        <div class="tl-date"><?= e($it['date'] ? date('d M Y', strtotime($it['date'])) : '—') ?></div>
        <div class="tl-card">
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:4px">
            <span class="pill <?= $kindColor[$it['kind']] ?? 'pill-gray' ?>"><?= e($it['kind']) ?></span>
            <?php if ($it['sub']): ?><span class="pill pill-gray"><?= e($it['sub']) ?></span><?php endif; ?>
            <?php if ($it['private']): ?><span class="pill pill-gray">🔒 Private</span><?php endif; ?>
            <strong><?= e($it['title']) ?></strong>
          </div>
          <?php foreach ($it['body'] as $label => $text): ?>
            <div style="font-size:13px;margin-top:4px"><span class="text-muted"><?= e($label) ?>:</span>
              <span style="white-space:pre-wrap"><?= e($text) ?></span></div>
          <?php endforeach; ?>
          <div class="text-muted" style="font-size:12px;margin-top:6px">
            By <?= e($it['by']) ?>
            <?php if ($it['report_id']): ?>
              · <a href="<?= e($base) ?>/medical-report-view.php?id=<?= $it['report_id'] ?>">Open report<?= $it['has_file'] ? ' 📎' : '' ?></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
