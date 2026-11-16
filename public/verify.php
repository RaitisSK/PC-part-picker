<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$token = (string) ($_GET['token'] ?? '');
$resent = false;

// Atkārtota nosūtīšana (tikai pieslēgtam lietotājam).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = Auth::requireLogin();
    if (Auth::checkCsrf($_POST['csrf'] ?? null) && !Auth::isVerified($user)) {
        Auth::issueVerification((int) $user['id']);
    }
    redirect(url('verify.php?sent=1&resent=1'));
}

render_header('', 'E-pasta apstiprināšana');
echo '<div class="auth-wrap card card-pad">';
if ($token !== '') {
    if (Auth::verify($token)) {
        echo '<h1>E-pasts apstiprināts</h1><p class="muted" style="margin-top:.5rem">Tagad vari saglabāt un kopīgot komplektācijas.</p>';
        echo '<a class="btn btn-primary" style="margin-top:1.2rem" href="' . e(url('index.php')) . '">Uz datora salikšanu</a>';
    } else {
        echo '<h1>Saite nav derīga</h1><div class="errors" style="margin-top:1rem"><p>Saite ir beigusies, jau izmantota vai aizstāta ar jaunāku.</p></div>';
        echo '<a class="btn" style="margin-top:1.2rem" href="' . e(url('verify.php?sent=1')) . '">Pieprasīt jaunu saiti</a>';
    }
} elseif (isset($_GET['sent'])) {
    $user = Auth::requireLogin();
    echo '<h1>Pārbaudi e-pastu</h1>';
    echo '<p class="muted" style="margin-top:.5rem">Nosūtījām apstiprināšanas saiti uz <strong>' . e((string) $user['email']) . '</strong>. Saite ir derīga 24 stundas.</p>';
    if (isset($_GET['resent'])) {
        echo '<div class="alert alert-ok" style="margin-top:1rem"><div>Jauna saite nosūtīta; iepriekšējā vairs nederēs.</div></div>';
    }
    if (config('mail_dev')) {
        echo '<div class="note-strip" style="margin-top:1rem">Izstrādes režīms: e-pasts netiek sūtīts, saite ir failā <span class="mono">storage/mail.log</span>.</div>';
    }
    if (!Auth::isVerified($user)) {
        echo '<form class="form" method="post"><input type="hidden" name="csrf" value="' . e(Auth::csrfToken()) . '">'
            . '<button class="btn btn-block" type="submit">Nosūtīt vēlreiz</button></form>';
    } else {
        echo '<p style="margin-top:1rem;color:var(--accent)">E-pasts jau ir apstiprināts.</p>';
    }
} else {
    redirect(url('index.php'));
}
echo '</div>';
render_footer();
