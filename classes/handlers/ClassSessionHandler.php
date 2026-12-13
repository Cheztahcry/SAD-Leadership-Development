<?php
declare(strict_types=1);

namespace Handlers;

use DateTime;
use Services\ClassSessions;

class ClassSessionHandler
{
    private const ALLOWED_MODES = ['Onsite', 'Online'];

    public function listSessions(): void
    {
        header('Content-Type: application/json');

        $service = new ClassSessions();
        echo json_encode(['success' => true, 'data' => $service->getAll()]);
    }

    public function addSession(): void
    {
        header('Content-Type: application/json');

        $teacherId    = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
        $lessonId     = filter_var($_POST['lesson_id'] ?? null, FILTER_VALIDATE_INT);
        $batchId      = filter_var($_POST['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $classDate    = trim((string)($_POST['class_date'] ?? ''));
        $deliveryMode = trim((string)($_POST['delivery_mode'] ?? ''));
        $roomType     = $deliveryMode === 'Onsite' ? trim((string)($_POST['room_type'] ?? '')) : '';

        if (
            $teacherId === false || $teacherId < 1 ||
            $lessonId === false || $lessonId < 1 ||
            $batchId === false || $batchId < 1 ||
            !$this->isValidDate($classDate) ||
            !in_array($deliveryMode, self::ALLOWED_MODES, true)
        ) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Valid teacher_id, lesson_id, batch_id, class_date (YYYY-MM-DD), and delivery_mode (Onsite or Online) are required.'
            ]);
            return;
        }

        $service = new ClassSessions();
        if (!$service->create($teacherId, $classDate, $deliveryMode, $lessonId, $batchId, $roomType)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create class session. Check that teacher, lesson, and batch IDs exist.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Class session created successfully.']);
    }

    public function editSession(): void
    {
        header('Content-Type: application/json');

        $classId      = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
        $teacherId    = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
        $lessonId     = filter_var($_POST['lesson_id'] ?? null, FILTER_VALIDATE_INT);
        $batchId      = filter_var($_POST['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $classDate    = trim((string)($_POST['class_date'] ?? ''));
        $deliveryMode = trim((string)($_POST['delivery_mode'] ?? ''));
        $roomType     = $deliveryMode === 'Onsite' ? trim((string)($_POST['room_type'] ?? '')) : '';

        if (
            $classId === false || $classId < 1 ||
            $teacherId === false || $teacherId < 1 ||
            $lessonId === false || $lessonId < 1 ||
            $batchId === false || $batchId < 1 ||
            !$this->isValidDate($classDate) ||
            !in_array($deliveryMode, self::ALLOWED_MODES, true)
        ) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Valid class_id, teacher_id, lesson_id, batch_id, class_date (YYYY-MM-DD), and delivery_mode (Onsite or Online) are required.'
            ]);
            return;
        }

        $service = new ClassSessions();
        if (!$service->update($classId, $teacherId, $classDate, $deliveryMode, $lessonId, $batchId, $roomType)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update class session.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Class session updated successfully.']);
    }

    public function removeSession(): void
    {
        header('Content-Type: application/json');

        $classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);

        if ($classId === false || $classId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid class_id is required.']);
            return;
        }

        $service = new ClassSessions();
        if (!$service->delete($classId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete class session.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Class session deleted successfully.']);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
?>