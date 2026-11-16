<?php
require __DIR__ . '/src/autoload.php';
$dsn = preg_replace('/dbname=[^;]*;?/', '', (string) config('db.dsn'));
$p = new PDO($dsn, (string) config('db.user'), (string) config('db.pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
echo '<pre>Connected as: ' . $p->query('SELECT CURRENT_USER()')->fetchColumn() . "\n\nGrants:\n";
foreach ($p->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $g) { echo htmlspecialchars($g) . "\n"; }
echo "\nDatabases visible:\n";
foreach ($p->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN) as $d) { echo $d . "\n"; }