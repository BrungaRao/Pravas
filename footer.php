<!-- FOOTER -->
  <footer class="footer-bottom">
      <span>© <?= date('Y') ?> Pravas. All rights reserved.</span>
</footer>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= SITE_URL ?>/js/main.js"></script>

<?php if (isset($_SESSION['flash_message'])): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      showToast('<?= addslashes($_SESSION['flash_message']) ?>', '<?= $_SESSION['flash_type'] ?? 'info' ?>');
    });
  </script>
  <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

</body>
</html>