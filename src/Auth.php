<?php
declare(strict_types=1);

/** Reģistrācija, pieslēgšanās, sesija, CSRF un e-pasta apstiprināšana. */
final class Auth
{
    private const IDLE_SECONDS = 1800;      // sesija beidzas pēc 30 min bezdarbības
    private const VERIFY_HOURS = 24;
    private static ?array $user = null;
    private static bool $userLoaded = false;

    // --- sesija ---------------------------------------------------------

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::isHttps(),   // lokāli uz XAMPP (HTTP) nevar būt Secure
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $now = time();
        if (isset($_SESSION['last']) && $now - (int) $_SESSION['last'] > self::IDLE_SECONDS) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last'] = $now;
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function user(): ?array
    {
        if (self::$userLoaded) {
            return self::$user;
        }
        self::start();
        self::$userLoaded = true;
        self::$user = null;
        if (isset($_SESSION['uid'])) {
            $st = Db::pdo()->prepare('SELECT id, email, display_name, role, email_verified_at FROM users WHERE id = ?');
            $st->execute([(int) $_SESSION['uid']]);
            self::$user = $st->fetch() ?: null;
        }
        return self::$user;
    }

    public static function isAdmin(?array $user): bool
    {
        return ($user['role'] ?? '') === 'admin';
    }

    public static function isVerified(?array $user): bool
    {
        return !empty($user['email_verified_at']);
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if ($user === null) {
            $next = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
            header('Location: ' . url('login.php?next=' . rawurlencode($next)));
            exit;
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if (!self::isAdmin($user)) {
            http_response_code(403);
            echo '403 — nav piekļuves';
            exit;
        }
        return $user;
    }

    /** Pēc pieslēgšanās atļauj pāradresēt tikai uz vietnes pašas .php lapu. */
    public static function safeNext(?string $next): string
    {
        if ($next !== null && preg_match('/^[a-z0-9_\-]+\.php$/i', $next)) {
            return url($next);
        }
        return url('index.php');
    }

    // --- CSRF -----------------------------------------------------------

    public static function csrfToken(): string
    {
        self::start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        return (string) $_SESSION['csrf'];
    }

    public static function checkCsrf(?string $token): bool
    {
        self::start();
        return $token !== null && isset($_SESSION['csrf']) && hash_equals((string) $_SESSION['csrf'], $token);
    }

    // --- reģistrācija un pieslēgšanās ----------------------------------

    /** @return list<string> kļūdu ziņojumi latviski (tukšs = viss kārtībā) */
    public static function validateRegistration(string $email, string $name, string $password): array
    {
        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Ievadi derīgu e-pasta adresi.';
        }
        if (trim($name) === '' || mb_strlen($name) > 80) {
            $errors[] = 'Ievadi vārdu (līdz 80 rakstzīmēm).';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Parolei jābūt vismaz 8 rakstzīmes garai.';
        }
        return $errors;
    }

    /** @return list<string> */
    public static function validatePassword(string $password): array
    {
        return strlen($password) < 8 ? ['Parolei jābūt vismaz 8 rakstzīmes garai.'] : [];
    }

    /** Maina paroli tikai ar pareizu pašreizējo paroli. */
    public static function changePassword(int $userId, string $current, string $new): bool
    {
        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$userId]);
        $hash = $st->fetchColumn();
        if ($hash === false || !password_verify($current, (string) $hash) || self::validatePassword($new) !== []) {
            return false;
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), $userId]);
        return true;
    }

    public static function updateName(int $userId, string $name): bool
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) {
            return false;
        }
        Db::pdo()->prepare('UPDATE users SET display_name = ? WHERE id = ?')->execute([$name, $userId]);
        self::$userLoaded = false;
        return true;
    }

    /** @throws DomainException ja e-pasts jau reģistrēts */
    public static function register(string $email, string $name, string $password): int
    {
        $pdo = Db::pdo();
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        try {
            $pdo->prepare('INSERT INTO users (email, display_name, password_hash) VALUES (?, ?, ?)')
                ->execute([strtolower(trim($email)), trim($name), $hash]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                throw new DomainException('email_taken');
            }
            throw $ex;
        }
        return (int) $pdo->lastInsertId();
    }

    public static function login(string $email, string $password): bool
    {
        $st = Db::pdo()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $st->execute([strtolower(trim($email))]);
        $row = $st->fetch();
        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            return false;
        }
        self::start();
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $row['id'];
        self::$userLoaded = false;
        return true;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
        self::$user = null;
        self::$userLoaded = true;
    }

    // --- e-pasta apstiprināšana ----------------------------------------

    /** @return array{token:string,hash:string} token tiek sūtīts e-pastā, datu bāzē glabājas tikai hash */
    public static function newToken(): array
    {
        $token = bin2hex(random_bytes(32));
        return ['token' => $token, 'hash' => hash('sha256', $token)];
    }

    public static function tokenMatches(string $token, string $hash): bool
    {
        return hash_equals($hash, hash('sha256', $token));
    }

    public static function tokenExpired(string $expiresAt, DateTimeImmutable $now): bool
    {
        return new DateTimeImmutable($expiresAt) < $now;
    }

    /** Izsniedz jaunu marķieri (vecie kļūst nederīgi) un atgriež to; nosūtīšana ir atsevišķi. */
    public static function issueVerificationToken(int $userId): string
    {
        $pdo = Db::pdo();
        $t = self::newToken();
        $expires = (new DateTimeImmutable('+' . self::VERIFY_HOURS . ' hours'))->format('Y-m-d H:i:s');
        $pdo->prepare('DELETE FROM email_verifications WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
            ->execute([$userId, $t['hash'], $expires]);
        return $t['token'];
    }

    public static function issueVerification(int $userId): void
    {
        $st = Db::pdo()->prepare('SELECT email FROM users WHERE id = ?');
        $st->execute([$userId]);
        $email = $st->fetchColumn();
        if ($email === false) {
            return;
        }
        $token = self::issueVerificationToken($userId);
        Mailer::send((string) $email, 'Apstiprini e-pasta adresi',
            "Sveiki!\n\nLai apstiprinātu e-pastu, atver saiti (derīga 24 stundas):\n"
            . url('verify.php?token=' . $token) . "\n\nJa tu nereģistrējies, ignorē šo ziņu.");
    }

    /** Vienreizlietojams: pie veiksmes marķieris tiek dzēsts. */
    public static function verify(string $token): bool
    {
        $pdo = Db::pdo();
        $hash = hash('sha256', $token);
        $st = $pdo->prepare('SELECT id, user_id, token_hash, expires_at FROM email_verifications WHERE token_hash = ?');
        $st->execute([$hash]);
        $row = $st->fetch();
        if (!$row || !self::tokenMatches($token, (string) $row['token_hash'])) {
            return false;
        }
        if (self::tokenExpired((string) $row['expires_at'], new DateTimeImmutable())) {
            $pdo->prepare('DELETE FROM email_verifications WHERE id = ?')->execute([$row['id']]);
            return false;
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ? AND email_verified_at IS NULL')->execute([$row['user_id']]);
        $pdo->prepare('DELETE FROM email_verifications WHERE id = ?')->execute([$row['id']]);
        $pdo->commit();
        self::$userLoaded = false;
        return true;
    }
}
