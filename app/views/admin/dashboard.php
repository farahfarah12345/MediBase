<?php // app/views/admin/dashboard.php ?>

<!-- Alerts for low stock / expiring -->
<?php foreach ($lowStock as $m): ?>
  <div class="alert alert-warning">⚠️ Low Stock: <strong><?= htmlspecialchars($m['medicine_name']) ?></strong> — only <?= $m['quantity'] ?> <?= htmlspecialchars($m['unit']) ?> remaining.</div>
<?php endforeach; ?>
<?php foreach ($expiring as $m): ?>
  <div class="alert alert-danger">🚨 Expiring Soon: <strong><?= htmlspecialchars($m['medicine_name']) ?></strong> expires on <?= $m['expiry_date'] ?>.</div>
<?php endforeach; ?>
<?php if ($openComplaints > 0): ?>
  <div class="alert alert-info">📨 You have <strong><?= $openComplaints ?></strong> open complaint(s). <a href="<?= BASE_URL ?>/public/admin/feedback.php">View →</a></div>
<?php endif; ?>

<!-- User counts -->
<div class="stat-grid">
  <div class="stat-card blue">
    <div class="num"><?= $counts['doctor'] ?? 0 ?></div>
    <div class="lbl">👨‍⚕️ Doctors</div>
  </div>
  <div class="stat-card green">
    <div class="num"><?= $counts['nurse'] ?? 0 ?></div>
    <div class="lbl">👩‍⚕️ Nurses</div>
  </div>
  <div class="stat-card purple">
    <div class="num"><?= $counts['patient'] ?? 0 ?></div>
    <div class="lbl">🎓 Patients</div>
  </div>
  <div class="stat-card orange">
    <div class="num"><?= $apptStats['Pending'] ?></div>
    <div class="lbl">📅 Pending Appts</div>
  </div>
  <div class="stat-card teal">
    <div class="num"><?= $apptStats['Confirmed'] ?></div>
    <div class="lbl">✅ Confirmed</div>
  </div>
  <div class="stat-card green">
    <div class="num"><?= $apptStats['Completed'] ?></div>
    <div class="lbl">🏁 Completed</div>
  </div>
  <div class="stat-card red">
    <div class="num"><?= count($pendingLabs) ?></div>
    <div class="lbl">🔬 Pending Labs</div>
  </div>
  <div class="stat-card orange">
    <div class="num"><?= count($lowStock) ?></div>
    <div class="lbl">💊 Low Stock Meds</div>
  </div>
  <div class="stat-card blue">
    <div class="num"><?= (int)$reportCount ?></div>
    <div class="lbl">📁 Medical Reports</div>
  </div>
  <div class="stat-card red">
    <div class="num"><?= (int)$admittedNow ?></div>
    <div class="lbl">🛏 Admitted now</div>
  </div>
  <div class="stat-card teal">
    <div class="num"><?= (int)$staffToday ?></div>
    <div class="lbl">🕘 Staff present today</div>
  </div>
</div>

<!-- Paper Fig. 6: dashboard outputs -->
<div class="grid-2 chart-grid">
  <div class="card"><div class="card-title">🏢 Appointments by department (bar)</div><div class="chart-box" style="height:340px"><canvas id="chDept"></canvas></div></div>
  <div class="card"><div class="card-title">📈 Patient growth trend (line)</div><div class="chart-box"><canvas id="chGrowth"></canvas></div></div>
  <div class="card"><div class="card-title">📁 Report types distribution (pie)</div><div class="chart-box"><canvas id="chTypes"></canvas></div></div>
  <div class="card"><div class="card-title">🗓 Monthly summary</div>
    <div class="table-wrap"><table data-no-enhance id="monthlySummary">
      <thead><tr><th>Month</th><th>Patients</th><th>Appointments</th><th>Reports</th><th>Lab Tests</th></tr></thead><tbody>
      <?php foreach ($figSummary as $r): ?><tr><td><?= e($r['month']) ?></td><td><?= (int)$r['patients'] ?></td><td><?= (int)$r['appointments'] ?></td><td><?= (int)$r['reports'] ?></td><td><?= (int)$r['lab_tests'] ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
</div>

<!-- Charts (Chart.js) -->
<div class="grid-2 chart-grid">
  <div class="card"><div class="card-title">📊 Appointments by status (bar)</div><div class="chart-box"><canvas id="chBar"></canvas></div></div>
  <div class="card"><div class="card-title">🔬 Lab tests by status (pie)</div><div class="chart-box"><canvas id="chPie"></canvas></div></div>
  <div class="card"><div class="card-title">📈 Appointment trend, 6 months (line)</div><div class="chart-box"><canvas id="chLine"></canvas></div></div>
  <div class="card"><div class="card-title">🏥 Patients by category (doughnut)</div><div class="chart-box"><canvas id="chDoughnut"></canvas></div></div>
  <div class="card" style="grid-column:1/-1"><div class="card-title">👥 New patient registrations, 6 months (area)</div><div class="chart-box" style="height:220px"><canvas id="chArea"></canvas></div></div>
</div>
<p id="chartsOffline" class="text-muted no-print" style="display:none;margin:-8px 0 16px">
  Charts need internet access to load Chart.js from a CDN. The numbers above and the tables below still work offline.</p>

<div class="grid-2">
  <!-- Common diagnoses -->
  <div class="card">
    <div class="card-title">🩺 Most Common Diagnoses</div>
    <?php if ($commonDx): ?>
      <?php foreach ($commonDx as $dx): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:13px">
          <span><?= htmlspecialchars($dx['diagnosis']) ?></span>
          <span class="pill pill-blue"><?= $dx['cnt'] ?> cases</span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted">No consultation records yet.</p>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2 mt-24">
  <!-- Top prescribed medicines -->
  <div class="card">
    <div class="card-title">💊 Top Prescribed Medicines</div>
    <?php if ($topMeds): ?>
      <?php foreach ($topMeds as $med): ?>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px">
          <span><?= htmlspecialchars($med['medicine_name']) ?></span>
          <span class="pill pill-green"><?= $med['times_prescribed'] ?>×</span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted">No prescription records yet.</p>
    <?php endif; ?>
  </div>

  <!-- Doctor workload -->
  <div class="card">
    <div class="card-title">👨‍⚕️ Doctor Workload</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Doctor</th><th>Specialization</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($doctors as $d): ?>
          <tr>
            <td><?= htmlspecialchars($d['full_name'] ?? $d['employee_id']) ?></td>
            <td class="text-muted"><?= htmlspecialchars($d['specialization'] ?? '—') ?></td>
            <td>
              <?php $s = $d['availability_status'];
                $cls = $s === 'Available' ? 'pill-green' : ($s === 'On Leave' ? 'pill-red' : 'pill-yellow');
              ?>
              <span class="pill <?= $cls ?>"><?= $s ?></span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Quick actions -->
<div class="card mt-24">
  <div class="card-title">⚡ Quick Actions</div>
  <div style="display:flex;flex-wrap:wrap;gap:10px">
    <a href="<?= BASE_URL ?>/public/admin/create-staff.php" class="btn btn-primary">➕ Add Doctor/Nurse</a>
    <a href="<?= BASE_URL ?>/public/admin/add-patient.php" class="btn btn-outline">🎓 Add Patient</a>
    <a href="<?= BASE_URL ?>/public/admin/medical-reports.php" class="btn btn-outline">📁 Medical Reports</a>
    <a href="<?= BASE_URL ?>/public/admin/medicines.php" class="btn btn-warning">💊 Manage Inventory</a>
    <a href="<?= BASE_URL ?>/public/admin/feedback.php" class="btn btn-secondary">📨 View Complaints</a>
    <a href="<?= BASE_URL ?>/public/admin/audit-log.php" class="btn btn-secondary">🛡️ Audit Log</a>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') { document.getElementById('chartsOffline').style.display = ''; return; }
  const apptStats = <?= json_encode([
      'labels' => ['Pending','Confirmed','Completed','Cancelled'],
      'data'   => [(int)$apptStats['Pending'], (int)$apptStats['Confirmed'], (int)$apptStats['Completed'], (int)$apptStats['Cancelled']],
  ], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const labs     = <?= json_encode(['labels'=>array_keys($labByStatus), 'data'=>array_values($labByStatus)], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const trend    = <?= json_encode(['labels'=>array_column($monthlyAppts,'month'), 'data'=>array_map('intval', array_column($monthlyAppts,'total'))], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const cats     = <?= json_encode(['labels'=>array_map('ucfirst', array_keys($patientRoles)), 'data'=>array_values($patientRoles)], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const regs     = <?= json_encode(['labels'=>array_column($regByMonth,'month'), 'data'=>array_map('intval', array_column($regByMonth,'total'))], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const dept   = <?= json_encode(['labels'=>array_column($figDept,'department'), 'data'=>array_map('intval', array_column($figDept,'total'))], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const growth = <?= json_encode(['labels'=>array_column($figGrowth,'label'), 'total'=>array_map('intval', array_column($figGrowth,'total')), 'new'=>array_map('intval', array_column($figGrowth,'new'))], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const rtypes = <?= json_encode(['labels'=>array_keys($figTypes), 'data'=>array_values($figTypes)], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const palette  = ['#2563eb','#16a34a','#d97706','#dc2626','#7c3aed','#0891b2'];
  const base = { responsive: true, maintainAspectRatio: false };
  const empty = (id, d) => { if (d.data.length && d.data.some(v => v > 0)) return false;
      const c = document.getElementById(id); c.parentNode.innerHTML = '<p class="text-muted text-center" style="padding:60px 0">No data yet</p>'; return true; };

  if (!empty('chDept', dept)) new Chart(chDept, { type: 'bar', data: { labels: dept.labels,
      datasets: [{ label: 'Appointments', data: dept.data, backgroundColor: '#2563eb' }] },
      options: { ...base, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { ticks: { autoSkip: false } } } } });
  if (!empty('chGrowth', {data: growth.total})) new Chart(chGrowth, { type: 'line', data: { labels: growth.labels,
      datasets: [{ label: 'Total patients', data: growth.total, borderColor: '#2563eb', backgroundColor: '#2563eb', tension: .3 },
                 { label: 'New patients', data: growth.new, borderColor: '#16a34a', backgroundColor: '#16a34a', tension: .3 }] },
      options: { ...base, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  if (!empty('chTypes', rtypes)) new Chart(chTypes, { type: 'pie', data: { labels: rtypes.labels,
      datasets: [{ data: rtypes.data, backgroundColor: palette }] }, options: base });
  if (!empty('chBar', apptStats)) new Chart(chBar, { type: 'bar', data: { labels: apptStats.labels,
      datasets: [{ label: 'Appointments', data: apptStats.data, backgroundColor: palette }] },
      options: { ...base, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  if (!empty('chPie', labs)) new Chart(chPie, { type: 'pie', data: { labels: labs.labels,
      datasets: [{ data: labs.data, backgroundColor: palette }] }, options: base });
  if (!empty('chLine', trend)) new Chart(chLine, { type: 'line', data: { labels: trend.labels,
      datasets: [{ label: 'Appointments', data: trend.data, borderColor: '#2563eb', backgroundColor: '#2563eb', tension: .3 }] },
      options: { ...base, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  if (!empty('chDoughnut', cats)) new Chart(chDoughnut, { type: 'doughnut', data: { labels: cats.labels,
      datasets: [{ data: cats.data, backgroundColor: palette }] }, options: base });
  if (!empty('chArea', regs)) new Chart(chArea, { type: 'line', data: { labels: regs.labels,
      datasets: [{ label: 'New patients', data: regs.data, borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,.25)', fill: true, tension: .3 }] },
      options: { ...base, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
})();
</script>
