<?php
declare(strict_types=1);

function test_validate_registration_rejects_short_password(): void
{
    $errors = Auth::validateRegistration('anna@example.lv', 'Anna', 'short');
    assertTrue($errors !== [], 'short password must fail');
}

function test_validate_registration_rejects_bad_email_and_empty_name(): void
{
    assertTrue(Auth::validateRegistration('nav-epasts', 'Anna', 'garaparole1') !== [], 'bad email');
    assertTrue(Auth::validateRegistration('anna@example.lv', '  ', 'garaparole1') !== [], 'empty name');
}

function test_validate_registration_ok(): void
{
    assertSame([], Auth::validateRegistration('anna@example.lv', 'Anna', 'garaparole1'));
}

function test_new_token_shape(): void
{
    $t = Auth::newToken();
    assertSame(64, strlen($t['token']));
    assertSame(hash('sha256', $t['token']), $t['hash']);
    assertTrue($t['token'] !== Auth::newToken()['token'], 'tokens must differ');
}

function test_token_matches(): void
{
    $t = Auth::newToken();
    assertTrue(Auth::tokenMatches($t['token'], $t['hash']), 'same token matches');
    assertTrue(!Auth::tokenMatches('x' . $t['token'], $t['hash']), 'other token fails');
}

function test_token_expiry(): void
{
    $exp = '2026-11-09 12:00:00';
    assertTrue(Auth::tokenExpired($exp, new DateTimeImmutable('2026-11-09 12:00:01')), 'after expiry');
    assertTrue(!Auth::tokenExpired($exp, new DateTimeImmutable('2026-11-09 11:59:59')), 'before expiry');
}

function test_is_admin(): void
{
    assertTrue(Auth::isAdmin(['role' => 'admin']), 'admin');
    assertTrue(!Auth::isAdmin(['role' => 'user']), 'user');
    assertTrue(!Auth::isAdmin(null), 'guest');
}

function test_is_verified(): void
{
    assertTrue(Auth::isVerified(['email_verified_at' => '2026-11-09 10:00:00']), 'verified');
    assertTrue(!Auth::isVerified(['email_verified_at' => null]), 'unverified');
    assertTrue(!Auth::isVerified(null), 'guest');
}

function test_safe_next_only_allows_local_php_pages(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public']);
    assertSame('http://localhost/pc-part-picker/public/builds.php', Auth::safeNext('builds.php'));
    assertSame('http://localhost/pc-part-picker/public/index.php', Auth::safeNext('https://evil.example/x'));
    assertSame('http://localhost/pc-part-picker/public/index.php', Auth::safeNext('//evil.example'));
    assertSame('http://localhost/pc-part-picker/public/index.php', Auth::safeNext(null));
}

function test_mailer_dev_mode_writes_log(): void
{
    config_override(['mail_dev' => true, 'mail_from' => 'no-reply@localhost']);
    $marker = 'marker-' . bin2hex(random_bytes(4));
    Mailer::send('anna@example.lv', 'Tēma', "Saite: http://x/$marker");
    assertTrue(str_contains((string) file_get_contents(Mailer::logPath()), $marker), 'log contains body');
}

function test_verify_rejects_used_expired_and_superseded_token(): void
{
    needDb();
    config_override([
        'db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: ''],
        'mail_dev' => true, 'mail_from' => 'no-reply@localhost', 'base_url' => 'http://localhost/x',
    ]);
    $pdo = Db::pdo();
    $email = 'test-' . bin2hex(random_bytes(4)) . '@example.lv';
    $uid = Auth::register($email, 'Tests', 'garaparole1');
    try {
        // superseded: pirmā marķiera vietā ir izsniegts otrs
        $first = Auth::issueVerificationToken($uid);
        $second = Auth::issueVerificationToken($uid);
        assertTrue(!Auth::verify($first), 'superseded token rejected');
        // beidzies
        $pdo->prepare('UPDATE email_verifications SET expires_at = ? WHERE user_id = ?')->execute(['2000-01-01 00:00:00', $uid]);
        assertTrue(!Auth::verify($second), 'expired token rejected');
        // derīgs un vienreizlietojams
        $third = Auth::issueVerificationToken($uid);
        assertTrue(Auth::verify($third), 'valid token accepted');
        assertTrue(!Auth::verify($third), 'used token rejected');
        $row = $pdo->prepare('SELECT email_verified_at FROM users WHERE id = ?');
        $row->execute([$uid]);
        assertTrue($row->fetchColumn() !== null, 'user marked verified');
    } finally {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
    }
}

function test_validate_password_minimum_length(): void
{
    assertTrue(Auth::validatePassword('1234567') !== [], '7 chars fails');
    assertSame([], Auth::validatePassword('12345678'));
}
