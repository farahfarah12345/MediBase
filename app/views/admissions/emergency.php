<?php /* vars: $q $results $card $role $base — Emergency access: quick patient history retrieval (audited) */ ?>
<div class="card" style="max-width:960px">
  <div class="card-title">🆘 Emergency access — quick patient history</div>
  <form method="GET" class="no-print" style="display:flex;gap:8px;margin-bottom:14px">
    <input class="form-control" style="flex:1" name="q" value="<?= e($q) ?>" placeholder="Name, patient ID, phone or email" autofocus>
    <button class="btn btn-primary" type="submit">Find patient</button>
  </form>
  <p class="text-muted no-print" style="font-size:12px;margin-bottom:12px">Opening a patient's emergency card is recorded in the audit log.</p>
  <?php if ($q !== '' && !$results && !$card): ?><p class="text-muted">No patient matches “<?= e($q) ?>”.</p><?php endif; ?>
  <?php if ($results): ?><div class="table-wrap"><table data-no-enhance>
    <thead><tr><th>Patient ID</th><th>Name</th><th>Category</th><th>Blood</th><th>Phone</th><th></th></tr></thead><tbody>
    <?php foreach ($results as $r): ?><tr><td><?= e($r['patient_uid']) ?></td><td><strong><?= e($r['full_name']) ?></strong></td>
      <td><?= e(ucfirst($r['role'])) ?></td><td><?= e($r['blood_group'] ?: '—') ?></td><td><?= e($r['contact_number'] ?: '—') ?></td>
      <td><a class="btn btn-sm btn-danger" href="?patient_id=<?= (int)$r['patient_id'] ?>">Open emergency card</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>

<?php if ($card): $p = $card['patient']; ?>
<div class="card mt-24" style="max-width:960px;border:2px solid #dc2626">
  <div class="card-title" style="justify-content:space-between">
    <span>🚨 <?= e(html_entity_decode($p['full_name'], ENT_QUOTES)) ?> <span class="pill pill-blue"><?= e($p['patient_uid']) ?></span></span>
    <span class="flex gap-8 no-print">
      <?php if (!$card['active'] && $role !== 'admin'): ?><a class="btn btn-sm btn-danger" href="<?= e($base) ?>/admission-form.php?type=Emergency&patient_id=<?= (int)$p['patient_id'] ?>">Emergency admit</a><?php endif; ?>
      <?php if ($role !== 'nurse'): ?><a class="btn btn-sm btn-outline" href="<?= e($base) ?>/patient-history.php?patient_id=<?= (int)$p['patient_id'] ?>">Full history</a><?php endif; ?>
    </span>
  </div>
  <?php if ($card['active']): ?><div class="alert alert-warning">Currently admitted — ADM-<?= (int)$card['active']['admission_id'] ?>
    (<?= e($card['active']['admission_type']) ?>, room <?= e($card['active']['room_number'] ?: '—') ?>).
    <a href="<?= e($base) ?>/admission-view.php?id=<?= (int)$card['active']['admission_id'] ?>">Open</a></div><?php endif; ?>
  <div class="form-row-3 mb-16">
    <div><span class="section-title">Blood group</span><strong style="font-size:20px"><?= e($p['blood_group'] ?: 'Unknown') ?></strong></div>
    <div><span class="section-title">Gender / Age</span><?= e(($p['gender'] ?: '—') . ' / ' . ageFromDob($p['date_of_birth'])) ?></div>
    <div><span class="section-title">Known illness</span><?= e($p['illness'] ?: 'None recorded') ?></div>
    <div><span class="section-title">Emergency contact</span><?= e(html_entity_decode((string)$p['emergency_contact_name'], ENT_QUOTES) ?: '—') ?><br>
        <strong><?= e($p['emergency_contact_phone'] ?: '') ?></strong></div>
    <div><span class="section-title">Patient phone</span><?= e($p['contact_number'] ?: '—') ?></div>
    <div><span class="section-title">Category</span><?= e(ucfirst($p['role'])) ?></div>
  </div>
  <div class="section-title">Allergies</div>
  <p style="margin-bottom:14px"><?php if (!$card['allergies']): ?><span class="text-muted">None recorded</span>
    <?php else: foreach ($card['allergies'] as $a): ?><span class="pill pill-red"><?= e($a['name']) ?> (<?= e($a['level']) ?>)</span> <?php endforeach; endif; ?></p>
  <?php if (!empty($p['medical_history'])): ?><div class="section-title">Medical history (self-reported)</div>
    <p style="white-space:pre-wrap;margin-bottom:14px"><?= e(html_entity_decode($p['medical_history'], ENT_QUOTES)) ?></p><?php endif; ?>
  <div class="section-title">Most recent entries</div>
  <?php if (!$card['recent']): ?><p class="text-muted">No history recorded.</p><?php else: foreach ($card['recent'] as $it): ?>
    <div style="border-left:3px solid #2563eb;padding:4px 10px;margin-bottom:8px">
      <strong><?= e($it['kind']) ?><?= $it['sub'] ? ' · '.e($it['sub']) : '' ?></strong> — <?= e($it['title']) ?>
      <span class="text-muted">(<?= e($it['date'] ? date('d M Y', strtotime($it['date'])) : '—') ?>)</span>
      <?php foreach ($it['body'] as $label => $text): ?><div style="font-size:13px"><span class="text-muted"><?= e($label) ?>:</span> <span style="white-space:pre-wrap"><?= e($text) ?></span></div><?php endforeach; ?>
    </div><?php endforeach; endif; ?>
</div>
<?php endif; ?>
