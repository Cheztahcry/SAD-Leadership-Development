<?php
namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

require_once dirname(__DIR__) . '/cores/Database.php';

class Facilitators extends Database {
    public function __construct() {
        parent::__construct();
    }

    public function addNetworkLeader(string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT add_network_leader(:p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create network leader error: " . $e->getMessage());
            return false;
        }
    }

    public function addTeacher(string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT add_teacher(:p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create teacher error: " . $e->getMessage());
            return false;
        }
    }
}