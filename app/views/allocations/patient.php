<?php /* vars: $rows $filters $limit $used $remaining $base */ $showPatient = false; ?>
<div class="card" style="max-width:520px;margin-bottom:20px">
  <div class="card-title">🧴 This month</div>
  <p>Received: <strong><?= (int)$used ?></strong> of <strong><?= (int)$limit ?></strong> allowed &nbsp;·&nbsp; Remaining: <strong><?= (int)$remaining ?></strong></p>
  <div style="background:#e5e7eb;border-radius:6px;height:10px;overflow:hidden"><div style="width:<?= $limit ? min(100, round($used/$limit*100)) : 0 ?>%;background:#2563eb;height:10px"></div></div>
</div>
<?php include __DIR__ . '/_list.php'; ?>
