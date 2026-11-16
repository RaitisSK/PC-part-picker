<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public static function logPath(): string
    {
        return dirname(__DIR__) . '/storage/mail.log';
    }

    /** Izstrādes režīmā (config mail_dev) e-pasts netiek sūtīts, bet ierakstīts storage/mail.log. */
    public static function send(string $to, string $subject, string $body): void
    {
        if (config('mail_dev')) {
            $entry = '[' . date('Y-m-d H:i:s') . "] To: $to | Subject: $subject\n$body\n\n";
            file_put_contents(self::logPath(), $entry, FILE_APPEND | LOCK_EX);
            return;
        }
        require_once dirname(__DIR__) . '/vendor/autoload.php';
        try {
            $m = new PHPMailer(true);
            $m->isSMTP();
            $m->Host       = 'smtp.gmail.com';
            $m->SMTPAuth   = true;
            $m->Username   = (string) config('smtp.user');
            $m->Password   = (string) config('smtp.pass');
            $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $m->Port       = 587;
            $m->CharSet    = 'UTF-8';
            $m->setFrom((string) config('smtp.user'), 'PC detaļu sekotājs');
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->Body    = $body;
            $m->send();
        } catch (Throwable $ex) {
            // Konts jau izveidots; lietotājs var spiest "Nosūtīt vēlreiz".
            file_put_contents(self::logPath(), '[' . date('Y-m-d H:i:s') . '] SEND FAILED to ' . $to . ': ' . $ex->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        }
    }
}