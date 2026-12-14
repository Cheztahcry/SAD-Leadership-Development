<?php
declare(strict_types=1);

namespace Handlers;

use Services\Enrollments;

class EnrollmentHandler
{
    private const ALLOWED_STATUSES = ['Active', 'Incomplete', 'Dropped', 'Graduated'];

    public function listEnrollments(): void
    {
        header('Content-Type: application/json');

        $batchId = filter_var($_GET['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $search  = trim((string)($_GET['q'] ?? ''));

        $service = new Enrollments();
        $records = $service->getAll($batchId !== false ? $batchId : null, $search);

        echo json_encode([
            'success' => true,
            'records' => $records,
            'data'    => $records
        ]);
    }

    public function createEnrollment(): void
    {
        header('Content-Type: application/json');

        $payload = $_POST;
        if (empty($payload)) {
            $raw = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($raw)) {
                $payload = $raw;
            }
        }

        $batchId   = filter_var($payload['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $memberIds = $payload['member_ids'] ?? [];

        if (!is_array($memberIds)) {
            $memberIds = [$memberIds];
        }

        if ($batchId === false || $batchId < 1 || empty($memberIds)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Please select at least one registered member and an open batch.'
            ]);
            return;
        }

        $service = new Enrollments();
        $result  = $service->enrollMembers($memberIds, $batchId);

        if (!$result['success']) {
            http_response_code(400);
            echo json_encode($result);
            return;
        }

        echo json_encode($result);
    }

    public function updateEnrollment(): void
    {
        header('Content-Type: application/json');

        $payload = $_POST;
        if (empty($payload)) {
            $raw = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($raw)) {
                $payload = $raw;
            }
        }

        $enrollmentId   = filter_var($payload['enrollment_id'] ?? null, FILTER_VALIDATE_INT);
        $studentId      = filter_var($payload['student_id'] ?? null, FILTER_VALIDATE_INT);
        $batchId        = filter_var($payload['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $status         = trim((string)($payload['status'] ?? 'Active'));
        $graduationDate = trim((string)($payload['graduation_date'] ?? ''));

        if (
            $enrollmentId === false || $enrollmentId < 1 ||
            $studentId === false || $studentId < 1 ||
            $batchId === false || $batchId < 1 ||
            !in_array($status, self::ALLOWED_STATUSES, true)
        ) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid enrollment update parameters.']);
            return;
        }

        $service = new Enrollments();
        if (!$service->update($enrollmentId, $studentId, $batchId, $status, $graduationDate ?: null)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update enrollment.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Enrollment updated successfully.']);
    }

    public function removeEnrollment(): void
    {
        header('Content-Type: application/json');

        $payload = $_POST;
        if (empty($payload)) {
            $raw = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($raw)) {
                $payload = $raw;
            }
        }

        $enrollmentId = filter_var($payload['enrollment_id'] ?? null, FILTER_VALIDATE_INT);
        if ($enrollmentId === false || $enrollmentId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid enrollment ID is required.']);
            return;
        }

        $service = new Enrollments();
        if (!$service->delete($enrollmentId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to remove enrollment.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Enrollment removed successfully.']);
    }
}