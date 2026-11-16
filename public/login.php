<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$next = (string) ($_REQUEST['next'] ?? '');
if (Auth::user()) {
    redirect(Auth::safeNext($next));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!Auth::checkCsrf($_POST['csrf'] ?? null)) {
        $error = 'Sesija beigusies, mēģini vēlreiz.';
    } elseif (Auth::login($email, (string) ($_POST['password'] ?? ''))) {
        redirect(Auth::safeNext($next));
    } else {
        $error = 'Nepareizs e-pasts vai parole.';
    }
}

render_header('', 'Pieslēgšanās');
?>
<div class="auth-wrap card card-pad">
  <h1>Pieslēgties</h1>
  <p class="muted">Turpini ar savām komplektācijām.</p>
  <?php if ($error !== ''): ?><div class="errors" style="margin-top:1rem"><p><?= e($error) ?></p></div><?php endif; ?>
  <form class="form" method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="email">E-pasts</label><input class="input" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" required></div>
    <div class="field"><label for="password">Parole</label><input class="input" id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary btn-block" type="submit">Pieslēgties</button>
  </form>
  <p class="muted" style="margin-top:1rem;font-size:.85rem">Nav konta? <a href="<?= e(url('register.php')) ?>" style="color:var(--accent)">Reģistrēties</a></p>
</div>
<?php render_footer();
