<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

if (Auth::user()) {
    redirect(url('index.php'));
}

$errors = [];
$old = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = ['name' => trim((string) ($_POST['name'] ?? '')), 'email' => trim((string) ($_POST['email'] ?? ''))];
    $password = (string) ($_POST['password'] ?? '');
    if (!Auth::checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Sesija beigusies, mēģini vēlreiz.';
    } else {
        $errors = Auth::validateRegistration($old['email'], $old['name'], $password);
        if ($errors === []) {
            try {
                $id = Auth::register($old['email'], $old['name'], $password);
                Auth::login($old['email'], $password);
                Auth::issueVerification($id);
                redirect(url('verify.php?sent=1'));
            } catch (DomainException) {
                $errors[] = 'Šis e-pasts jau ir reģistrēts.';
            }
        }
    }
}

render_header('', 'Reģistrācija');
?>
<div class="auth-wrap card card-pad">
  <h1>Izveidot kontu</h1>
  <p class="muted">Saglabā komplektācijas un dalies ar tām.</p>
  <?php if ($errors): ?><div class="errors" style="margin-top:1rem"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
  <form class="form" method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
    <div class="field"><label for="name">Vārds, uzvārds</label><input class="input" id="name" name="name" value="<?= e($old['name']) ?>" maxlength="80" autocomplete="name" required></div>
    <div class="field"><label for="email">E-pasts</label><input class="input" id="email" name="email" type="email" value="<?= e($old['email']) ?>" autocomplete="email" required></div>
    <div class="field"><label for="password">Parole</label><input class="input" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><span class="hint">Vismaz 8 rakstzīmes.</span></div>
    <button class="btn btn-primary btn-block" type="submit">Reģistrēties</button>
  </form>
  <p class="muted" style="margin-top:1rem;font-size:.85rem">Jau ir konts? <a href="<?= e(url('login.php')) ?>" style="color:var(--accent)">Pieslēgties</a></p>
</div>
<?php render_footer();
