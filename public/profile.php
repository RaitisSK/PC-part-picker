<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireLogin();
$msg = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Sesija beigusies, mēģini vēlreiz.';
    } elseif (($_POST['action'] ?? '') === 'name') {
        Auth::updateName((int) $user['id'], (string) ($_POST['name'] ?? '')) ? $msg = 'Vārds atjaunināts.' : $errors[] = 'Ievadi vārdu (līdz 80 rakstzīmēm).';
    } elseif (($_POST['action'] ?? '') === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if (Auth::validatePassword($new) !== []) {
            $errors = Auth::validatePassword($new);
        } elseif (!Auth::changePassword((int) $user['id'], (string) ($_POST['current'] ?? ''), $new)) {
            $errors[] = 'Pašreizējā parole nav pareiza.';
        } else {
            $msg = 'Parole nomainīta.';
        }
    }
    $user = Auth::user() ?? $user;
}

render_header('', 'Profila iestatījumi');
?>
<div class="crumbs">Profils / Iestatījumi</div>
<div class="page-head"><h1 class="page-title" style="font-size:1.9rem;font-weight:500">Profila iestatījumi</h1></div>
<?php if ($msg !== ''): ?><div class="alert alert-ok" style="margin-bottom:1rem"><?= icon('check', 16) ?><div><?= e($msg) ?></div></div><?php endif; ?>
<?php if ($errors): ?><div class="errors" style="margin-bottom:1rem"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
<div class="stack" style="max-width:34rem">
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">E-pasts</h2>
    <p style="margin-top:.5rem"><span class="mono"><?= e((string) $user['email']) ?></span>
      <?= Auth::isVerified($user) ? '<span class="badge badge-ok" style="margin-left:.5rem">' . icon('check', 12) . ' Apstiprināts</span>' : '<span class="badge badge-warn" style="margin-left:.5rem">Nav apstiprināts</span>' ?></p>
    <?php if (!Auth::isVerified($user)): ?>
      <form method="post" action="<?= e(url('verify.php')) ?>" style="margin-top:.8rem"><input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>"><button class="btn btn-sm" type="submit">Nosūtīt apstiprinājumu vēlreiz</button></form>
    <?php endif; ?></section>
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">Vārds</h2>
    <form class="form" method="post"><input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>"><input type="hidden" name="action" value="name">
      <div class="field"><label for="name">Vārds, uzvārds</label><input class="input" id="name" name="name" value="<?= e((string) $user['display_name']) ?>" maxlength="80" required></div>
      <button class="btn" type="submit">Saglabāt vārdu</button></form></section>
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">Parole</h2>
    <form class="form" method="post"><input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>"><input type="hidden" name="action" value="password">
      <div class="field"><label for="current">Pašreizējā parole</label><input class="input" id="current" name="current" type="password" autocomplete="current-password" required></div>
      <div class="field"><label for="new">Jaunā parole</label><input class="input" id="new" name="new" type="password" minlength="8" autocomplete="new-password" required><span class="hint">Vismaz 8 rakstzīmes.</span></div>
      <button class="btn" type="submit">Nomainīt paroli</button></form></section>
</div>
<?php render_footer();
