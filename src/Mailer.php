<?php
declare(strict_types=1);

final class Mailer
{
    public static function logPath(): string
    {
        return Storage::path('mail.log');
    }

    /** Izstrādes režīmā (config mail_dev) e-pasts netiek sūtīts, bet ierakstīts storage/mail.log. Atgriež, vai izdevās. */
    public static function send(string $to, string $subject, string $body): bool
    {
        if (config('mail_dev')) {
            $entry = '[' . date('Y-m-d H:i:s') . "] To: $to | Subject: $subject\n$body\n\n";
            return Storage::append(self::logPath(), $entry);
        }
        $headers = 'From: ' . config('mail_from') . "\r\nContent-Type: text/plain; charset=UTF-8";
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
}
