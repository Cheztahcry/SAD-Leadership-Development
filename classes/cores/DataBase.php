<?php
declare(strict_types=1);

namespace Cores;

use PDO;
use PDOException;

abstract class DataBase
{
    protected ?PDO $pdo = null;
    protected string $activeNode = 'primary';

    public function __construct()
    {
        $host     = getenv('DB_HOST') ?: 'db';
        $port     = getenv('DB_PORT') ?: '5432';
        $dbname   = getenv('DB_DATABASE') ?: '';
        $user     = getenv('DB_USERNAME') ?: '';
        $password = getenv('DB_PASSWORD') ?: '';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $primaryDsn = "pgsql:host={$host};port={$port};dbname={$dbname};connect_timeout=2";

        try {
            $this->pdo = new PDO($primaryDsn, $user, $password, $options);
            $this->activeNode = 'primary';
        } catch (PDOException $e) {
            $fallbackHost = trim((string) getenv('DB_FALLBACK_HOST'));
            $fallbackPort = getenv('DB_FALLBACK_PORT') ?: '5434';

            if ($fallbackHost === '') {
                throw new PDOException($e->getMessage(), (int) $e->getCode());
            }

            try {
                $fallbackDsn = "pgsql:host={$fallbackHost};port={$fallbackPort};dbname={$dbname};connect_timeout=2";
                $this->pdo = new PDO($fallbackDsn, $user, $password, $options);
                $this->activeNode = 'standby';
            } catch (PDOException $fallbackError) {
                throw new PDOException($fallbackError->getMessage(), (int) $fallbackError->getCode());
            }
        }
    }

    public function getActiveNode(): string
    {
        return $this->activeNode;
    }
}