<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Batches extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function create(string $batchName, int $ldLevelNo, bool $isEnrollmentOpen): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_batch(
                    :p_batch_name::VARCHAR,
                    :p_ld_level_no::INT,
                    :p_is_enrollment_open::BOOLEAN
                )"
            );
            $stmt->bindValue(':p_batch_name', $batchName, PDO::PARAM_STR);
            $stmt->bindValue(':p_ld_level_no', $ldLevelNo, PDO::PARAM_INT);
            $stmt->bindValue(':p_is_enrollment_open', $isEnrollmentOpen, PDO::PARAM_BOOL);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create batch error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT batch_id, batch_name, ld_level_no, is_enrollment_open
                 FROM batches
                 ORDER BY is_enrollment_open DESC, batch_id ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch batches error: " . $e->getMessage());
            return [];
        }
    }

    public function update(int $batchId, string $batchName, int $ldLevelNo, bool $isEnrollmentOpen): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_batch(
                    :p_batch_id::INT,
                    :p_batch_name::VARCHAR,
                    :p_ld_level_no::INT,
                    :p_is_enrollment_open::BOOLEAN
                )"
            );
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_name', $batchName, PDO::PARAM_STR);
            $stmt->bindValue(':p_ld_level_no', $ldLevelNo, PDO::PARAM_INT);
            $stmt->bindValue(':p_is_enrollment_open', $isEnrollmentOpen, PDO::PARAM_BOOL);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update batch error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $batchId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_batch(:p_batch_id::INT)");
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete batch error: " . $e->getMessage());
            return false;
        }
    }
}