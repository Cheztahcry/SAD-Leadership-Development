<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Feedbacks extends DataBase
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
                    feedback_id,
                    feedback_type,
                    first_name,
                    last_name,
                    TRIM(CONCAT(first_name, ' ', last_name)) AS full_name,
                    email,
                    section,
                    message,
                    attachment_path,
                    is_read,
                    submitted_at
                FROM feedback
                ORDER BY submitted_at DESC, feedback_id DESC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch feedback error: " . $e->getMessage());
            return [];
        }
    }

    public function create(array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_feedback(
                    :p_feedback_type::VARCHAR,
                    :p_first_name::VARCHAR,
                    :p_last_name::VARCHAR,
                    :p_email::VARCHAR,
                    :p_section::VARCHAR,
                    :p_message::TEXT,
                    :p_attachment_path::VARCHAR
                )"
            );
            $stmt->bindValue(':p_feedback_type', $data['feedback_type'], PDO::PARAM_STR);
            $stmt->bindValue(':p_first_name', $data['first_name'], PDO::PARAM_STR);
            $stmt->bindValue(':p_last_name', $data['last_name'], PDO::PARAM_STR);
            $stmt->bindValue(':p_email', ($data['email'] ?? '') !== '' ? $data['email'] : null, ($data['email'] ?? '') !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':p_section', $data['section'], PDO::PARAM_STR);
            $stmt->bindValue(':p_message', $data['message'], PDO::PARAM_STR);
            $stmt->bindValue(':p_attachment_path', ($data['attachment_path'] ?? '') !== '' ? $data['attachment_path'] : null, ($data['attachment_path'] ?? '') !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create feedback error: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus(int $feedbackId, bool $isRead): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_feedback_status(
                    :p_feedback_id::INT,
                    :p_is_read::BOOLEAN
                )"
            );
            $stmt->bindValue(':p_feedback_id', $feedbackId, PDO::PARAM_INT);
            $stmt->bindValue(':p_is_read', $isRead, PDO::PARAM_BOOL);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update feedback status error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $feedbackId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_feedback(:p_feedback_id::INT)");
            $stmt->bindValue(':p_feedback_id', $feedbackId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete feedback error: " . $e->getMessage());
            return false;
        }
    }
}