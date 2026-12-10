<?php
declare(strict_types=1);

/**
 * Lapas sākums: <head>, galvene ar navigāciju un lietotāja izvēlni.
 * $active: 'build' | 'catalog' | 'builds' | 'admin' | '' (nekas neaktīvs).
 * $title: lapas nosaukums cilnē (pēc formāta "Datora komplektācija · {$title}").
 */
function render_header(string $active, string $title): void
{
    $user = class_exists('Auth') ? Auth::user() : null;
    $nav = [
        'build'   => ['Datora salikšana', 'index.php', 'grid'],
        'catalog' => ['Detaļu katalogs', 'catalog.php', 'grid'],
        'builds'  => ['Manas komplektācijas', 'builds.php', 'folder'],
    ];
    ?><!doctype html>
<html lang="lv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Datora komplektācija · <?= e($title) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<?php $themeCss = $user ? Theme::cssForUser((int) $user['id']) : ''; if ($themeCss !== ''): ?><style id="user-theme"><?= e($themeCss) ?></style><?php endif; ?>
</head>
<body>
<header class="topbar">
  <div class="container topbar-in">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark"><?= icon('chip', 20) ?></span>
      <span class="brand-text"><strong>Datora komplektācija</strong><small>PRECIZITĀTE KATRĀ DETAĻĀ</small></span>
    </a>
    <nav class="nav" aria-label="Galvenā navigācija">
      <?php foreach ($nav as $key => [$label, $file, $ico]): ?>
        <a href="<?= e(url($file)) ?>" class="nav-link<?= $active === $key ? ' is-active' : '' ?>"><?= icon($ico, 15) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
      <?php if ($user && Auth::isAdmin($user)): ?>
        <a href="<?= e(url('admin/index.php')) ?>" class="nav-link<?= $active === 'admin' ? ' is-active' : '' ?>"><?= icon('wrench', 15) ?><span>Administrēšana</span></a>
      <?php endif; ?>
    </nav>
    <div class="topbar-user">
      <?php if ($user): ?>
        <!-- *Velāk pievienošu notifikāciju pogu. Nepietika laiks viņu izzveidot strādošu. -->
        <!-- <button class="icon-btn" type="button" aria-label="Paziņojumi"><?= icon('bell', 17) ?></button> -->
        <details class="user-menu">
          <summary><span class="avatar"><?= e(initials((string) $user['display_name'])) ?></span><span class="user-name"><?= e((string) $user['display_name']) ?></span><?= icon('chevron', 14) ?></summary>
          <div class="menu">
            <a href="<?= e(url('profile.php')) ?>">Profila iestatījumi</a>
            <form method="post" action="<?= e(url('logout.php')) ?>">
              <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
              <button type="submit">Iziet</button>
            </form>
          </div>
        </details>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Pieslēgties</a>
        <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Reģistrēties</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="container page">
<?php
}
