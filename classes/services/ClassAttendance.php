<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;
use Throwable;

class ClassAttendance extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getSessionWithRoster(int $classId): ?array
    {
        try {
            $sessionStmt = $this->pdo->prepare(
                "SELECT
                    cs.class_id,
                    cs.class_date,
                    cs.delivery_mode,
                    cs.room_type,
                    cs.batch_id,
                    b.batch_name,
                    b.ld_level_no,
                    l.lesson_no,
                    l.lesson_title,
                    CONCAT(t.first_name, ' ', t.last_name) AS teacher_name
                 FROM class_sessions cs
                 JOIN batches b ON b.batch_id = cs.batch_id
                 JOIN lessons l ON l.lesson_id = cs.lesson_id
                 JOIN teachers t ON t.teacher_id = cs.teacher_id
                 WHERE cs.class_id = :class_id"
            );
            $sessionStmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
            $sessionStmt->execute();
            $session = $sessionStmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                return null;
            }

            $rosterStmt = $this->pdo->prepare(
                "SELECT
                    e.enrollment_id,
                    e.student_id,
                    e.status AS enrollment_status,
                    s.first_name,
                    s.last_name,
                    sa.attendance_id,
                    COALESCE(sa.is_present, FALSE) AS is_present,
                    (
                        SELECT COUNT(DISTINCT cs2.lesson_id)
                        FROM student_attendance sa2
                        JOIN class_sessions cs2 ON cs2.class_id = sa2.class_id
                        WHERE sa2.enrollment_id = e.enrollment_id
                          AND sa2.is_present = TRUE
                    ) AS lessons_completed
                 FROM enrollments e
                 JOIN students s ON s.student_id = e.student_id
                 LEFT JOIN student_attendance sa
                    ON sa.enrollment_id = e.enrollment_id
                   AND sa.class_id = :class_id
                 WHERE e.batch_id = :batch_id
                 ORDER BY s.last_name ASC, s.first_name ASC"
            );
            $rosterStmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
            $rosterStmt->bindValue(':batch_id', (int)$session['batch_id'], PDO::PARAM_INT);
            $rosterStmt->execute();
            $roster = $rosterStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($roster as &$row) {
                $row['enrollment_id']     = (int)$row['enrollment_id'];
                $row['student_id']        = (int)$row['student_id'];
                $row['attendance_id']     = $row['attendance_id'] !== null ? (int)$row['attendance_id'] : null;
                $row['is_present']        = filter_var($row['is_present'], FILTER_VALIDATE_BOOLEAN);
                $row['lessons_completed'] = (int)$row['lessons_completed'];
            }
            unset($row);

            return [
                'session' => $session,
                'roster'  => $roster,
            ];
        } catch (PDOException $e) {
            error_log('Fetch class attendance error: ' . $e->getMessage());
            return null;
        }
    }

    public function saveRosterAttendance(int $classId, array $presentEnrollmentIds): array
    {
        $sessionStmt = $this->pdo->prepare('SELECT batch_id FROM class_sessions WHERE class_id = :class_id');
        $sessionStmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $sessionStmt->execute();
        $batchId = $sessionStmt->fetchColumn();

        if ($batchId === false) {
            return ['success' => false, 'message' => 'Class session not found.'];
        }

        $enrStmt = $this->pdo->prepare('SELECT enrollment_id FROM enrollments WHERE batch_id = :batch_id');
        $enrStmt->bindValue(':batch_id', (int)$batchId, PDO::PARAM_INT);
        $enrStmt->execute();
        $validEnrollmentIds = array_map('intval', $enrStmt->fetchAll(PDO::FETCH_COLUMN));

        $existingStmt = $this->pdo->prepare(
            'SELECT enrollment_id, attendance_id FROM student_attendance WHERE class_id = :class_id'
        );
        $existingStmt->bindValue(':class_id', $classId, PDO::PARAM_INT);
        $existingStmt->execute();
        $existingMap = [];
        foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $existingMap[(int)$row['enrollment_id']] = (int)$row['attendance_id'];
        }

        $presentSet = array_flip(array_map('intval', $presentEnrollmentIds));

        try {
            $this->pdo->beginTransaction();

            $insertStmt = $this->pdo->prepare(
                'SELECT create_attendance(:p_class_id::INT, :p_enrollment_id::INT, :p_is_present::BOOLEAN)'
            );
            $updateStmt = $this->pdo->prepare(
                'SELECT update_attendance(:p_attendance_id::INT, :p_class_id::INT, :p_enrollment_id::INT, :p_is_present::BOOLEAN)'
            );

            $presentCount = 0;
            foreach ($validEnrollmentIds as $enrollmentId) {
                $isPresent = isset($presentSet[$enrollmentId]);
                if ($isPresent) {
                    $presentCount++;
                }

                if (isset($existingMap[$enrollmentId])) {
                    $updateStmt->bindValue(':p_attendance_id', $existingMap[$enrollmentId], PDO::PARAM_INT);
                    $updateStmt->bindValue(':p_class_id', $classId, PDO::PARAM_INT);
                    $updateStmt->bindValue(':p_enrollment_id', $enrollmentId, PDO::PARAM_INT);
                    $updateStmt->bindValue(':p_is_present', $isPresent, PDO::PARAM_BOOL);
                    $updateStmt->execute();
                } else {
                    $insertStmt->bindValue(':p_class_id', $classId, PDO::PARAM_INT);
                    $insertStmt->bindValue(':p_enrollment_id', $enrollmentId, PDO::PARAM_INT);
                    $insertStmt->bindValue(':p_is_present', $isPresent, PDO::PARAM_BOOL);
                    $insertStmt->execute();
                }
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => "Attendance saved ({$presentCount} of " . count($validEnrollmentIds) . ' students present).',
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Save class attendance error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Database error while saving class attendance.'];
        }
    }
}