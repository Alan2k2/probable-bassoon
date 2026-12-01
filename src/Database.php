<?php
declare(strict_types=1);

namespace Cms;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $dsn = Config::get('DB_DSN');
        if (!str_starts_with($dsn, 'mysql:') || !str_contains($dsn, 'charset=utf8mb4')) {
            throw new RuntimeException('Set a MySQL PDO DSN with charset=utf8mb4.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];
        $ca = Config::get('DB_SSL_CA');
        if ($ca !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $connection = new PDO($dsn, Config::get('DB_USER'), Config::get('DB_PASSWORD'), $options);
        if ($ca !== '') {
            $status = $connection->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();
            if (empty($status['Value'])) {
                throw new RuntimeException('The MySQL connection did not negotiate TLS.');
            }
        }
        return $connection;
    }
}
