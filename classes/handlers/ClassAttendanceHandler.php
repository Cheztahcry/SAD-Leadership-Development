<?php
declare(strict_types=1);

namespace Handlers;

use Services\ClassAttendance;

class ClassAttendanceHandler
{
    public function getSessionAttendance(): void
    {
        header('Content-Type: application/json');

        $classId = filter_var($_GET['class_id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($classId === false || $classId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid class session ID is required.']);
            return;
        }

        $service = new ClassAttendance();
        $data    = $service->getSessionWithRoster($classId);

        if ($data === null) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Class session not found.']);
            return;
        }

        echo json_encode([
            'success' => true,
            'session' => $data['session'],
            'roster'  => $data['roster'],
        ]);
    }

    public function saveSessionAttendance(): void
    {
        header('Content-Type: application/json');

        $payload = $_POST;
        if (empty($payload)) {
            $raw = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($raw)) {
                $payload = $raw;
            }
        }

        $classId    = filter_var($payload['class_id'] ?? $payload['id'] ?? null, FILTER_VALIDATE_INT);
        $presentIds = $payload['present_enrollment_ids'] ?? [];

        if (!is_array($presentIds)) {
            $presentIds = [$presentIds];
        }

        if ($classId === false || $classId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid class session ID is required.']);
            return;
        }

        $service = new ClassAttendance();
        $result  = $service->saveRosterAttendance($classId, $presentIds);

        if (!$result['success']) {
            http_response_code(400);
            echo json_encode($result);
            return;
        }

        echo json_encode($result);
    }
}   