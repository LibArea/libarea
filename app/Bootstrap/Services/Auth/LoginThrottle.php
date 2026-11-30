<?php

declare(strict_types=1);

namespace App\Bootstrap\Services\Auth;

use Hleb\Static\DB;
use Hleb\Static\Request;

/**
 * Rate limit for failed sign-in attempts.
 * Ограничение числа неудачных попыток входа.
 */
class LoginThrottle
{
    private const TABLE = 'users_login_attempts';

    /**
     * Whether the e-mail or the IP has exhausted its failed attempts.
     * Исчерпан ли лимит неудачных попыток для e-mail или IP.
     */
    public static function tooMany(string $email, string|null $ip = null): bool
    {
        $row = DB::run(
            "SELECT
                SUM(attempt_email = :email) AS by_email,
                SUM(attempt_ip = :ip) AS by_ip
                    FROM " . self::TABLE . "
                        WHERE attempt_success = 0 AND attempt_date > :since",
            [
                'email' => self::normalize($email),
                'ip'    => $ip ?? self::ip(),
                'since' => self::since(),
            ]
        )->fetch();

        return (int)($row['by_email'] ?? 0) >= self::limit('login_email_limit', 5)
            || (int)($row['by_ip'] ?? 0) >= self::limit('login_ip_limit', 20);
    }

    /**
     * Records a failed attempt and prunes old entries.
     * Записывает неудачную попытку и чистит устаревшие записи.
     */
    public static function fail(string $email, string|null $ip = null): void
    {
        $email = self::normalize($email);
        $ip    = $ip ?? self::ip();

        DB::run(
            "INSERT INTO " . self::TABLE . " (attempt_email, attempt_ip, attempt_success, attempt_date)
                VALUES (:email, :ip, 0, :date)",
            ['email' => $email, 'ip' => $ip, 'date' => date('Y-m-d H:i:s')]
        );

        $before = date('Y-m-d H:i:s', time() - self::limit('login_keep', 86400));

        DB::run(
            "DELETE FROM " . self::TABLE . "
                WHERE attempt_date < :before AND (attempt_email = :email OR attempt_ip = :ip)",
            ['before' => $before, 'email' => $email, 'ip' => $ip]
        );

        // Occasional global cleanup for random e-mails and rotating IPs.
        if (mt_rand(1, 100) === 1) {
            DB::run(
                "DELETE FROM " . self::TABLE . " WHERE attempt_date < :before",
                ['before' => $before]
            );
        }
    }

    /**
     * Drops the failed attempts after a successful sign-in.
     * Сбрасывает счётчик после успешного входа.
     */
    public static function clear(string $email): void
    {
        DB::run(
            "DELETE FROM " . self::TABLE . " WHERE attempt_email = :email",
            ['email' => self::normalize($email)]
        );
    }

    private static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function since(): string
    {
        return date('Y-m-d H:i:s', time() - self::limit('login_window', 900));
    }

    private static function ip(): string
    {
        try {
            return (string)Request::getUri()->getIp();
        } catch (\Throwable) {
            return '';
        }
    }

    private static function limit(string $key, int $default): int
    {
        $value = (int)(config('security', $key) ?? 0);

        return $value > 0 ? $value : $default;
    }
}
