<?php /* vars: $today $records $month $role $base $success $error */
$pill = ['Present'=>'pill-green','Late'=>'pill-orange','Absent'=>'pill-red','Leave'=>'pill-blue']; ?>
<?php if (!empty($success)): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)):   ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card" style="max-width:760px">
  <div class="card-title">🕘 Today — <?= e(date('l, d M Y')) ?></div>
  <?php if ($today): ?>
    <p>Status: <span class="pill <?= $pill[$today['status']] ?? 'pill-gray' ?>"><?= e($today['status']) ?></span>
       · Checked in at <strong><?= e(substr((string)$today['check_in'], 0, 5) ?: '—') ?></strong>
       · Check-out: <strong><?= $today['check_out'] ? e(substr($today['check_out'], 0, 5)) : 'not yet' ?></strong></p>
    <p class="text-muted" style="font-size:12px">Check-in is recorded automatically when you sign in. After <?= e(substr(ATTENDANCE_LATE_AFTER, 0, 5)) ?> it counts as Late.</p>
    <form method="POST" action="<?= e($base) ?>/attendance-checkout.php" style="margin-top:10px">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <button class="btn btn-primary" type="submit">Check out now</button></form>
  <?php else: ?><p class="text-muted">No attendance recorded for today yet. It is recorded when you sign in.</p><?php endif; ?>
</div>
<div class="card mt-24" style="max-width:760px">
  <div class="card-title" style="justify-content:space-between"><span>My attendance — <?= e(date('F Y', strtotime($month.'-01'))) ?></span>
    <span class="flex gap-8 no-print"><form method="GET"><input type="month" name="month" value="<?= e($month) ?>" onchange="this.form.submit()" class="form-control"></form>
    <a class="btn btn-sm btn-outline" href="<?= e($base) ?>/attendance-export.php?month=<?= e($month) ?>">⬇ CSV</a></span></div>
  <div class="table-wrap"><table data-export-name="my-attendance">
    <thead><tr><th>Date</th><th>Status</th><th>Check in</th><th>Check out</th><th>Source</th></tr></thead><tbody>
    <?php if (!$records): ?><tr><td colspan="5" style="text-align:center;padding:20px;color:#9ca3af">No records this month.</td></tr>
    <?php else: foreach ($records as $r): ?><tr><td><?= e(date('D, d M Y', strtotime($r['attendance_date']))) ?></td>
      <td><span class="pill <?= $pill[$r['status']] ?? 'pill-gray' ?>"><?= e($r['status']) ?></span></td>
      <td><?= e(substr((string)$r['check_in'], 0, 5) ?: '—') ?></td><td><?= e(substr((string)$r['check_out'], 0, 5) ?: '—') ?></td>
      <td><?= e($r['source']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
</div>
