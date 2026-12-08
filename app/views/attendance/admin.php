<?php /* vars: $date $month $rows $summary $base $success $error */
$pill = ['Present'=>'pill-green','Late'=>'pill-orange','Absent'=>'pill-red','Leave'=>'pill-blue']; ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
  <div class="card-title" style="justify-content:space-between"><span>🕘 Staff attendance — <?= e(date('l, d M Y', strtotime($date))) ?></span>
    <form method="GET" class="no-print flex gap-8"><input type="date" name="date" max="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" class="form-control" onchange="this.form.submit()">
      <input type="hidden" name="month" value="<?= e($month) ?>"></form></div>
  <div class="table-wrap"><table data-export-name="attendance-<?= e($date) ?>" data-filter-col="1" data-filter-label="Role">
    <thead><tr><th>Name</th><th>Role</th><th>Employee ID</th><th>Status</th><th>Check in</th><th>Check out</th><th>Source</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
      <td><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted"><?= e($r['department'] ?: '') ?></small></td>
      <td><?= e(ucfirst($r['staff_role'])) ?></td><td><?= e($r['employee_id']) ?></td>
      <td><?= $r['status'] ? '<span class="pill '.($pill[$r['status']] ?? 'pill-gray').'">'.e($r['status']).'</span>' : '<span class="pill pill-gray">Not marked</span>' ?></td>
      <td><?= e(substr((string)$r['check_in'], 0, 5) ?: '—') ?></td><td><?= e(substr((string)$r['check_out'], 0, 5) ?: '—') ?></td>
      <td><?= e($r['source'] ?: '—') ?></td>
      <td><button type="button" class="btn btn-sm btn-outline"
            onclick="fillMark(<?= (int)$r['user_id'] ?>,'<?= e(addslashes($r['full_name'])) ?>','<?= e($r['status'] ?: 'Present') ?>','<?= e(substr((string)$r['check_in'],0,5)) ?>','<?= e(substr((string)$r['check_out'],0,5)) ?>')">Mark / edit</button></td>
    </tr><?php endforeach; ?></tbody></table></div>
</div>

<div class="card mt-24 no-print" id="markCard" style="max-width:720px">
  <div class="card-title">✏️ Mark or correct attendance</div>
  <form method="POST" action="<?= e($base) ?>/attendance-mark.php">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-row">
      <div class="form-group"><label>Staff member</label><select class="form-control" name="user_id" id="mUser" required><option value="">— Select —</option>
        <?php foreach ($rows as $r): ?><option value="<?= (int)$r['user_id'] ?>"><?= e($r['full_name']) ?> (<?= e($r['staff_role']) ?>)</option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Date</label><input class="form-control" type="date" name="attendance_date" id="mDate" max="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required></div>
    </div>
    <div class="form-row-3">
      <div class="form-group"><label>Status</label><select class="form-control" name="status" id="mStatus"><?php foreach (['Present','Late','Absent','Leave'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Check in</label><input class="form-control" type="time" name="check_in" id="mIn"></div>
      <div class="form-group"><label>Check out</label><input class="form-control" type="time" name="check_out" id="mOut"></div>
    </div>
    <div class="form-group"><label>Note</label><input class="form-control" name="note" maxlength="250" placeholder="Optional"></div>
    <button class="btn btn-primary" type="submit">Save</button>
  </form>
</div>
<script>
function fillMark(id, name, status, inT, outT){
  document.getElementById('mUser').value = id; document.getElementById('mStatus').value = status;
  document.getElementById('mIn').value = inT; document.getElementById('mOut').value = outT;
  document.getElementById('mDate').value = '<?= e($date) ?>';
  document.getElementById('markCard').scrollIntoView({behavior:'smooth'});
}
</script>

<div class="card mt-24">
  <div class="card-title" style="justify-content:space-between"><span>📅 Monthly summary — <?= e(date('F Y', strtotime($month.'-01'))) ?></span>
    <span class="flex gap-8 no-print"><form method="GET"><input type="hidden" name="date" value="<?= e($date) ?>">
      <input type="month" name="month" value="<?= e($month) ?>" class="form-control" onchange="this.form.submit()"></form>
      <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/attendance-export.php?month=<?= e($month) ?>">⬇ Records (CSV)</a></span></div>
  <div class="table-wrap"><table data-export-name="attendance-summary-<?= e($month) ?>">
    <thead><tr><th>Name</th><th>Role</th><th>Employee ID</th><th>Present</th><th>Late</th><th>Absent</th><th>Leave</th><th>Days recorded</th></tr></thead><tbody>
    <?php foreach ($summary as $s): ?><tr><td><?= e($s['full_name']) ?></td><td><?= e(ucfirst($s['staff_role'])) ?></td><td><?= e($s['employee_id']) ?></td>
      <td><?= (int)$s['present'] ?></td><td><?= (int)$s['late'] ?></td><td><?= (int)$s['absent'] ?></td><td><?= (int)$s['on_leave'] ?></td><td><?= (int)$s['days_recorded'] ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
