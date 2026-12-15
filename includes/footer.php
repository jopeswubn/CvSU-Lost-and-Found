</main>
<footer class="site-footer">
  <div class="container">&copy; <?= date('Y') ?> Lost &amp; Found Management System.</div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
<script>
  document.querySelectorAll('[data-dismiss-after]').forEach(function (notice) {
    window.setTimeout(function () {
      notice.classList.add('is-dismissing');
      window.setTimeout(function () { notice.remove(); }, 350);
    }, Number(notice.dataset.dismissAfter));
  });
</script>
</body>
</html>
