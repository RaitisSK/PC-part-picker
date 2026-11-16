<?php
declare(strict_types=1);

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
        $headers = 'From: ' . config('mail_from') . "\r\nContent-Type: text/plain; charset=UTF-8";
        mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
}
