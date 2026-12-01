<?php
declare(strict_types=1);
// Krāsu priekšskatījums profila lapai: pārbauda krāsas un atgriež CSS. Neko nesaglabā, tāpēc sesija nav vajadzīga.
require __DIR__ . '/../../src/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$check = Theme::validate(['bg' => $_GET['bg'] ?? null, 'text' => $_GET['text'] ?? null, 'accent' => $_GET['accent'] ?? null]);
echo json_encode(['errors' => $check['errors'], 'css' => $check['colors'] !== null ? Theme::css($check['colors']) : ''], JSON_UNESCAPED_UNICODE);
