<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Limite les essais de connexion : 5 échecs / 15 min par (téléphone + IP), 20 par IP. */
final class LoginThrottle
{
    private const WINDOW_MINUTES = 15;
    private const MAX_PER_PHONE_IP = 5;
    private const MAX_PER_IP = 20;

    public function isBlocked(string $phone, string $ip): bool
    {
        $byPair = Database::fetchOne(
            'SELECT COUNT(*) AS n FROM tentatives_connexion
             WHERE telephone = :t AND ip = :ip AND cree_le > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)',
            ['t' => $phone, 'ip' => $ip]
        );
        if ((int) $byPair['n'] >= self::MAX_PER_PHONE_IP) {
            return true;
        }
        $byIp = Database::fetchOne(
            'SELECT COUNT(*) AS n FROM tentatives_connexion
             WHERE ip = :ip AND cree_le > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)',
            ['ip' => $ip]
        );
        return (int) $byIp['n'] >= self::MAX_PER_IP;
    }

    public function hit(string $phone, string $ip): void
    {
        Database::execute('INSERT INTO tentatives_connexion (telephone, ip) VALUES (:t, :ip)', ['t' => $phone, 'ip' => $ip]);
        if (random_int(1, 20) === 1) {
            Database::execute('DELETE FROM tentatives_connexion WHERE cree_le < (NOW() - INTERVAL 1 DAY)');
        }
    }

    public function clear(string $phone, string $ip): void
    {
        Database::execute('DELETE FROM tentatives_connexion WHERE telephone = :t AND ip = :ip', ['t' => $phone, 'ip' => $ip]);
    }
}
