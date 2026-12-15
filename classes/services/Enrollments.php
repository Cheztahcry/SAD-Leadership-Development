<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Enrollments extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAll(?int $batchId = null, string $search = ''): array
    {
        try {
            $sql = "
                SELECT
                    e.enrollment_id,
                    e.student_id,
                    e.batch_id,
                    e.status,
                    e.graduation_date,
                    s.first_name,
                    s.last_name,
                    s.gender,
                    s.enrolled_at,
                    b.batch_name,
                    b.ld_level_no,
                    b.is_enrollment_open,
                    COALESCE(nl.first_name || ' ' || nl.last_name, '') AS network_leader,
                    COUNT(DISTINCT CASE WHEN sa.is_present = TRUE THEN cs.lesson_id END) AS lessons_completed
                FROM enrollments e
                INNER JOIN students s ON s.student_id = e.student_id
                INNER JOIN batches b ON b.batch_id = e.batch_id
                LEFT JOIN network_leaders nl ON nl.leader_id = s.leader_id
                LEFT JOIN student_attendance sa ON sa.enrollment_id = e.enrollment_id
                LEFT JOIN class_sessions cs ON cs.class_id = sa.class_id
                WHERE 1 = 1
            ";

            $params = [];

            if ($batchId !== null && $batchId > 0) {
                $sql .= " AND e.batch_id = :batch_id";
                $params[':batch_id'] = $batchId;
            }

            if ($search !== '') {
                $sql .= " AND (
                    LOWER(s.first_name || ' ' || s.last_name) LIKE :q
                    OR LOWER(b.batch_name) LIKE :q
                )";
                $params[':q'] = '%' . mb_strtolower($search) . '%';
            }

            $sql .= "
                GROUP BY
                    e.enrollment_id, s.student_id, b.batch_id, nl.leader_id
                ORDER BY s.enrolled_at DESC, e.enrollment_id DESC
            ";

            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch enrollments error: " . $e->getMessage());
            return [];
        }
    }

    public function enrollMembers(array $memberIds, int $batchId): array
    {
        try {
            // 1. Enforce open batch enrollment window
            $batchStmt = $this->pdo->prepare(
                "SELECT batch_name, is_enrollment_open FROM batches WHERE batch_id = :batch_id"
            );
            $batchStmt->bindValue(':batch_id', $batchId, PDO::PARAM_INT);
            $batchStmt->execute();
            $batch = $batchStmt->fetch(PDO::FETCH_ASSOC);

            if (!$batch) {
                return ['success' => false, 'message' => 'Selected batch does not exist.'];
            }

            if (!$batch['is_enrollment_open']) {
                return ['success' => false, 'message' => 'Enrollment is currently closed for ' . $batch['batch_name'] . '.'];
            }

            // Fallback leader_id if an approved member does not have leader_id set yet
            $defaultLeaderStmt = $this->pdo->query("SELECT leader_id FROM network_leaders ORDER BY leader_id ASC LIMIT 1");
            $fallbackLeaderId = $defaultLeaderStmt->fetchColumn();

            $this->pdo->beginTransaction();

            $enrolledCount = 0;
            $skippedCount = 0;

            $memberStmt = $this->pdo->prepare(
                "SELECT member_id, leader_id, first_name, last_name, gender
                 FROM members
                 WHERE member_id = :member_id AND status = 'Approved'"
            );

            $findStudentStmt = $this->pdo->prepare(
                "SELECT student_id FROM students
                 WHERE LOWER(first_name) = LOWER(:first_name)
                   AND LOWER(last_name) = LOWER(:last_name)
                 LIMIT 1"
            );

            $insertStudentStmt = $this->pdo->prepare(
                "SELECT create_student_record(
                    :leader_id::INT,
                    :first_name::VARCHAR,
                    :last_name::VARCHAR,
                    :gender::VARCHAR
                )"
            );

            $enrollStmt = $this->pdo->prepare(
                "SELECT create_enrollment(
                    :p_student_id::INT,
                    :p_batch_id::INT,
                    'Active'::VARCHAR,
                    NULL::DATE
                )"
            );

            foreach ($memberIds as $rawId) {
                $memberId = filter_var($rawId, FILTER_VALIDATE_INT);
                if ($memberId === false || $memberId < 1) {
                    continue;
                }

                $memberStmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
                $memberStmt->execute();
                $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

                if (!$member) {
                    continue;
                }

                $leaderId = $member['leader_id'] ?: $fallbackLeaderId;
                if (!$leaderId) {
                    $this->pdo->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Please add at least one Network Leader before enrolling students.'
                    ];
                }

                // Reuse existing student record or create one
                $findStudentStmt->bindValue(':first_name', $member['first_name'], PDO::PARAM_STR);
                $findStudentStmt->bindValue(':last_name', $member['last_name'], PDO::PARAM_STR);
                $findStudentStmt->execute();
                $studentId = $findStudentStmt->fetchColumn();

                if (!$studentId) {
                    $insertStudentStmt->bindValue(':leader_id', (int)$leaderId, PDO::PARAM_INT);
                    $insertStudentStmt->bindValue(':first_name', $member['first_name'], PDO::PARAM_STR);
                    $insertStudentStmt->bindValue(':last_name', $member['last_name'], PDO::PARAM_STR);
                    $insertStudentStmt->bindValue(':gender', $member['gender'], PDO::PARAM_STR);
                    $insertStudentStmt->execute();
                    $studentId = $insertStudentStmt->fetchColumn();
                }

                $enrollStmt->bindValue(':p_student_id', (int)$studentId, PDO::PARAM_INT);
                $enrollStmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);
                $enrollStmt->execute();
                $outcome = (string)$enrollStmt->fetchColumn();

                if (str_contains($outcome, 'already enrolled')) {
                    $skippedCount++;
                } else {
                    $enrolledCount++;
                }
            }

            $this->pdo->commit();

            if ($enrolledCount === 0 && $skippedCount > 0) {
                return [
                    'success' => false,
                    'message' => 'All selected members are already enrolled in ' . $batch['batch_name'] . '.'
                ];
            }

            $msg = "{$enrolledCount} " . ($enrolledCount === 1 ? 'student' : 'students') . " enrolled in {$batch['batch_name']}.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} already enrolled skipped.)";
            }

            return ['success' => true, 'message' => $msg];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("Create enrollment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error while enrolling students.'];
        }
    }

    public function update(int $enrollmentId, int $studentId, int $batchId, string $status, ?string $graduationDate): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_enrollment(
                    :p_enrollment_id::INT,
                    :p_student_id::INT,
                    :p_batch_id::INT,
                    :p_status::VARCHAR,
                    :p_graduation_date::DATE
                )"
            );
            $stmt->bindValue(':p_enrollment_id', $enrollmentId, PDO::PARAM_INT);
            $stmt->bindValue(':p_student_id', $studentId, PDO::PARAM_INT);
            $stmt->bindValue(':p_batch_id', $batchId, PDO::PARAM_INT);
            $stmt->bindValue(':p_status', $status, PDO::PARAM_STR);
            if ($graduationDate === null || $graduationDate === '') {
                $stmt->bindValue(':p_graduation_date', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(':p_graduation_date', $graduationDate, PDO::PARAM_STR);
            }

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update enrollment error: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $enrollmentId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_enrollment(:p_enrollment_id::INT)");
            $stmt->bindValue(':p_enrollment_id', $enrollmentId, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete enrollment error: " . $e->getMessage());
            return false;
        }
    }
}