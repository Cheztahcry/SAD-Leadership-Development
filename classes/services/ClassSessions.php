<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class ClassSessions extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function create(
        int $teacherId,
        string $classDate,
        string $deliveryMode,
        int $lessonId,
        int $batchId
    ): bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_class_session(
                    :p_teacher_id::INT,
                    :p_class_date::DATE,
                    :p_delivery_mode::VARCHAR,
                    :p_lesson_id::INT,
                    :p_batch_id::INT
                )"
            );
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            $stmt->bindValue(':p_class_date', $classDate, PDO::PARAM_STR);
            $stmt->bindValue(':p_delivery_mode', $deliveryMode, PDO::PARAM_STR);
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create class session error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT * FROM get_all_class_sessions()");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Fetch class sessions error: " . $e->getMessage());
            return [];
        }
    }

    public function update(
        int $classId,
        int $teacherId,
        string $classDate,
        string $deliveryMode,
        int $lessonId,
        int $batchId
    ): bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_class_session(
                    :p_class_id::INT,
                    :p_teacher_id::INT,
                    :p_class_date::DATE,
                    :p_delivery_mode::VARCHAR,
                    :p_lesson_id::INT,
                    :p_batch_id::INT
                )"
            );
            $stmt->bindValue(':p_class_id', $classId, PDO::PARAM_INT);
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            $stmt->bindValue(':p_class_date', $classDate, PDO::PARAM_STR);
            $stmt->bindValue(':p_delivery_mode', $deliveryMode, PDO::PARAM_STR);
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update class session error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $classId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_class_session(:p_class_id::INT)");
            $stmt->bindValue(':p_class_id', $classId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete class session error: " . $e->getMessage());
            return false;
        }
    }
}
?>