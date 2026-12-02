<?php
declare(strict_types=1);

/** Lapas beigas: kājene ar paziņojumu par cenām un saitēm. $extra_js: papildu skripti. */
function render_footer(array $extra_js = []): void
{
    ?>
</main>
<footer class="footer">
  <div class="container footer-in">
    <span class="footer-note"><?= icon('info', 14) ?> Cenas ir piemēri, nevis aktuāli veikalu piedāvājumi. Piegāde nav iekļauta.</span>
    <span class="footer-links">
      <a href="<?= e(url('help.php')) ?>">Palīdzība</a>
      <a href="<?= e(url('report.php')) ?>">Ziņot par kļūdu</a>
      <span class="footer-lang">LV / EUR</span>
    </span>
  </div>
</footer>
<?php foreach (array_unique(array_merge($extra_js, ['lightbox.js'])) as $js): ?>
<script src="<?= e(url('assets/js/' . $js)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
