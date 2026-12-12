<?php
namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

require_once dirname(__DIR__) . '/cores/Database.php';

class Accounts extends Database {
    public function __construct() {
        parent::__construct();
    }

    public function signUp(string $first_name, string $last_name, string $username, string $password): bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT admin_signup(:p_first_name, :p_last_name, :p_username, :p_password_hash)"
            );
            $stmt->bindValue(':p_first_name', $first_name, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $last_name, PDO::PARAM_STR);
            $stmt->bindValue(':p_username', $username, PDO::PARAM_STR);
            $stmt->bindValue(':p_password_hash', $password, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Cant save user data. Please signup again: " . $e->getMessage());
            return false;
        }
    }
    public function signIn(string $username, string $password): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM admin_signin(:p_username::VARCHAR)");
            $stmt->bindValue(':p_username', $username, PDO::PARAM_STR);
            $stmt->execute();

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$admin || !password_verify($password, $admin['password_hash'])) {
                return false;
            }
            session_regenerate_id(true);
            $_SESSION['admin_id']   = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
            return true;
        } catch (PDOException $e) {
            error_log("Sign-in error: " . $e->getMessage());
            return false;
        }
    }
}