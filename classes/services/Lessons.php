<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Lessons extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function create(int $lessonNo, string $lessonTitle): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_lesson(:p_lesson_no::INT, :p_lesson_title::VARCHAR)"
            );
            $stmt->bindValue(':p_lesson_no', $lessonNo, PDO::PARAM_INT);
            $stmt->bindValue(':p_lesson_title', $lessonTitle, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create lesson error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT lesson_id, lesson_no, lesson_title
                FROM lessons
                ORDER BY lesson_no ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch lessons error: " . $e->getMessage());
            return [];
        }
    }

    public function update(int $lessonId, int $lessonNo, string $lessonTitle): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_lesson(
                    :p_lesson_id::INT,
                    :p_lesson_no::INT,
                    :p_lesson_title::VARCHAR
                )"
            );
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);
            $stmt->bindValue(':p_lesson_no', $lessonNo, PDO::PARAM_INT);
            $stmt->bindValue(':p_lesson_title', $lessonTitle, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update lesson error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $lessonId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_lesson(:p_lesson_id::INT)");
            $stmt->bindValue(':p_lesson_id', $lessonId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete lesson error: " . $e->getMessage());
            return false;
        }
    }
}