<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

require_once dirname(__DIR__) . '/cores/Database.php';

class ClassSessions extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT
                    cs.class_id,
                    cs.teacher_id,
                    (t.first_name || ' ' || t.last_name) AS teacher_name,
                    cs.lesson_id,
                    l.lesson_no,
                    l.lesson_title,
                    cs.batch_id,
                    b.batch_name,
                    cs.class_date,
                    cs.delivery_mode,
                    cs.room_type
                FROM class_sessions cs
                JOIN teachers t ON t.teacher_id = cs.teacher_id
                JOIN lessons l ON l.lesson_id = cs.lesson_id
                JOIN batches b ON b.batch_id = cs.batch_id
                ORDER BY cs.class_date ASC, cs.class_id ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch class sessions error: " . $e->getMessage());
            return [];
        }
    }

    public function create(
        int $teacherId,
        string $classDate,
        string $deliveryMode,
        int $lessonId,
        int $batchId,
        string $roomType
    ): bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_class_session(
                    :p_teacher_id::INT,
                    :p_class_date::DATE,
                    :p_delivery_mode::VARCHAR,
                    :p_lesson_id::INT,
                    :p_batch_id::INT,
                    :p_room_type::VARCHAR
                )"
            );
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            $stmt->bindValue(':p_class_date', $classDate, PDO::PARAM_STR);
            $stmt->bindValue(':p_delivery_mode', $deliveryMode, PDO::PARAM_STR);
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);
            $stmt->bindValue(':p_room_type', $roomType, $roomType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create class session error: " . $e->getMessage());
            return false;
        }
    }

    public function update(
        int $classId,
        int $teacherId,
        string $classDate,
        string $deliveryMode,
        int $lessonId,
        int $batchId,
        string $roomType
    ): bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_class_session(
                    :p_class_id::INT,
                    :p_teacher_id::INT,
                    :p_class_date::DATE,
                    :p_delivery_mode::VARCHAR,
                    :p_lesson_id::INT,
                    :p_batch_id::INT,
                    :p_room_type::VARCHAR
                )"
            );
            $stmt->bindValue(':p_class_id', $classId, PDO::PARAM_INT);
            $stmt->bindValue(':p_teacher_id', $teacherId, PDO::PARAM_INT);
            $stmt->bindValue(':p_class_date', $classDate, PDO::PARAM_STR);
            $stmt->bindValue(':p_delivery_mode', $deliveryMode, PDO::PARAM_STR);
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);
            $stmt->bindValue(':p_room_type', $roomType, $roomType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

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