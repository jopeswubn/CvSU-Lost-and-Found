</main>
<footer class="site-footer<?= !empty($is_auth_page) ? ' auth-footer' : '' ?>">
  <div class="container footer-content">
    <span>&copy; <?= date('Y') ?> CvSU Lost and Found Management System.</span>
    <details class="footer-authors">
      <summary>Authors</summary>
      <div class="footer-authors-panel">
        <ul class="footer-authors-list">
          <li>Adriel Luis H. Roncal</li>
          <li>Aeithan Artim P. Feliciano</li>
          <li>Erastus Arnon Brethren C. Catapang</li>
          <li>John Raymond E. Selpo</li>
          <li>Kenth Gladwin C. Gamayon</li>
          <li>Paul Gabriel B. Pagdanganan</li>
          <li>Quirksten B. Fajutagana</li>
          <li>Ralph Laurence Q. Valenzuela</li>
        </ul>
      </div>
    </details>
  </div>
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
