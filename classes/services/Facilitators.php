<?php
namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

require_once dirname(__DIR__) . '/cores/Database.php';

class Facilitators extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    // ==========================
    // NETWORK LEADERS
    // ==========================

    public function getAllNetworkLeaders(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT leader_id, first_name, last_name
                FROM network_leaders
                ORDER BY last_name ASC, first_name ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Get network leaders error: " . $e->getMessage());
            return [];
        }
    }

    public function addNetworkLeader(string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT register_network_leader(:p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create network leader error: " . $e->getMessage());
            return false;
        }
    }

    public function updateNetworkLeader(int $leaderId, string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_network_leader(:p_leader_id::INT, :p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_leader_id', $leaderId, PDO::PARAM_INT);
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update network leader error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteNetworkLeader(int $leaderId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_network_leader(:p_leader_id::INT)");
            $stmt->bindValue(':p_leader_id', $leaderId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete network leader error: " . $e->getMessage());
            return false;
        }
    }

    // ==========================
    // TEACHERS
    // ==========================

    public function getAllTeachers(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT teacher_id, first_name, last_name
                FROM teachers
                ORDER BY last_name ASC, first_name ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Get teachers error: " . $e->getMessage());
            return [];
        }
    }

    public function addTeacher(string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT register_teacher(:p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create teacher error: " . $e->getMessage());
            return false;
        }
    }

    public function updateTeacher(int $teacherId, string $firstName, string $lastName): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_teacher(:p_teacher_id::INT, :p_first_name::VARCHAR, :p_last_name::VARCHAR)"
            );
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            $stmt->bindValue(':p_first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $lastName, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update teacher error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteTeacher(int $teacherId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_teacher(:p_teacher_id::INT)");
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete teacher error: " . $e->getMessage());
            return false;
        }
    }
}