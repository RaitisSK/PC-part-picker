<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::user();
$done = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim((string) ($_POST['message'] ?? ''));
    if (!Auth::checkCsrf($_POST['csrf'] ?? null)) {
        $error = 'Sesija beigusies, mēģini vēlreiz.';
    } elseif (mb_strlen($message) < 5) {
        $error = 'Apraksti problēmu vismaz dažos vārdos.';
    } else {
        if (Storage::append(Storage::path('reports.log'), formatReport($_POST, $user ? (int) $user['id'] : null, new DateTimeImmutable()))) {
            $done = true;
        } else {
            $error = 'Ziņojumu neizdevās saglabāt (serverim nav tiesību rakstīt mapē storage). Lūdzu, pastāsti to administratoram.';
        }
    }
}

render_header('', 'Ziņot par kļūdu');
?>
<div class="auth-wrap card card-pad" style="max-width:34rem">
  <h1>Ziņot par kļūdu</h1>
  <p class="muted">Pastāsti, kas nogāja greizi vai kura cena nav pareiza.</p>
  <?php if ($done): ?><div class="alert alert-ok" style="margin-top:1rem"><?= icon('check', 16) ?><div>Paldies! Ziņojums saņemts.</div></div>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="errors" style="margin-top:1rem"><p><?= e($error) ?></p></div><?php endif; ?>
    <form class="form" method="post"><input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
      <div class="field"><label for="type">Veids</label><select class="select" id="type" name="type"><option value="bug">Kļūda lietotnē</option><option value="price">Nepareiza cena</option><option value="compat">Nepareiza saderības pārbaude</option><option value="other">Cits</option></select></div>
      <div class="field"><label for="message">Apraksts</label><textarea class="input" id="message" name="message" rows="5" maxlength="2000" required></textarea></div>
      <div class="field"><label for="contact">E-pasts atbildei (nav obligāts)</label><input class="input" id="contact" name="contact" type="email" maxlength="120" value="<?= e((string) ($user['email'] ?? '')) ?>"></div>
      <button class="btn btn-primary btn-block" type="submit">Nosūtīt</button></form>
  <?php endif; ?>
</div>
<?php render_footer();
