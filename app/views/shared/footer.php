    <!-- Print-only footer -->
    <div class="print-footer">
      <div><p>Generated: <?= date('d M Y, H:i:s') ?></p>
           <p>By: <?= e($user['full_name'] ?: $user['email']) ?> (<?= e(ucfirst($role)) ?>)</p></div>
      <div style="text-align:center"><p class="sig-line">Authorized Signature</p><p>Clinic Director / Medical Officer</p></div>
      <div style="text-align:right"><p><?= e(CLINIC_NAME) ?></p><p>Confidential medical record</p></div>
    </div>
  </div><!-- /.content -->
</div><!-- /.main-area -->
</div><!-- /.app-wrap -->

<script>
// Highlight active nav link
document.querySelectorAll('.sb-link').forEach(link => {
  if (window.location.pathname.endsWith(link.getAttribute('href').split('/').pop())) {
    link.classList.add('active');
  }
});
</script>
</body>
</html>
