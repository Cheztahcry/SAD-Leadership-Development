<?php
declare(strict_types=1);
namespace Cores;
use PDO;
use PDOException;
    abstract class DataBase{
        protected ?PDO $pdo = null;
        public function __construct(
        ){
            $host     = getenv('DB_HOST') ?: 'db';
            $port     = getenv('DB_PORT') ?: '5432';
            $dbname   = getenv('DB_DATABASE') ?: '';
            $user     = getenv('DB_USERNAME') ?: '';
            $password = getenv('DB_PASSWORD') ?: '';
            $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
            $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                $this->pdo = new PDO($dsn, $user, $password, $options);
            }
            catch (PDOException $e) {
                throw new PDOException($e->getMessage(), (int)$e->getCode());

            }
        }
}
?>
