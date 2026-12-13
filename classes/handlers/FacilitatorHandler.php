<?php
declare(strict_types=1);

namespace Handlers;

use Services\Facilitators;

class FacilitatorHandler
{
    private function getRequestData(): array
    {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        return $_POST;
    }

    // ==========================
    // NETWORK LEADERS
    // ==========================

    public function getNetworkLeaders(): void
    {
        header('Content-Type: application/json');
        $service = new Facilitators();
        $records = $service->getAllNetworkLeaders();

        echo json_encode([
            'success' => true,
            'data'    => $records,
            'records' => $records
        ]);
    }

    public function createNetworkLeader(): void
    {
        header('Content-Type: application/json');

        $raw       = $this->getRequestData();
        $firstName = trim((string)($raw['first_name'] ?? ''));
        $lastName  = trim((string)($raw['last_name'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'First name and last name are required.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->addNetworkLeader($firstName, $lastName)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to add network leader.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Network leader added.']);
    }

    public function updateNetworkLeader(): void
    {
        header('Content-Type: application/json');

        $raw       = $this->getRequestData();
        $leaderId  = (int)($raw['leader_id'] ?? $raw['id'] ?? 0);
        $firstName = trim((string)($raw['first_name'] ?? ''));
        $lastName  = trim((string)($raw['last_name'] ?? ''));

        if ($leaderId <= 0 || $firstName === '' || $lastName === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid leader ID, first name, and last name are required.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->updateNetworkLeader($leaderId, $firstName, $lastName)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update network leader.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Network leader updated.']);
    }

    public function deleteNetworkLeader(): void
    {
        header('Content-Type: application/json');

        $raw      = $this->getRequestData();
        $leaderId = (int)($raw['leader_id'] ?? $raw['id'] ?? 0);

        if ($leaderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid network leader ID.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->deleteNetworkLeader($leaderId)) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Unable to delete network leader. They may still have assigned students.'
            ]);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Network leader deleted.']);
    }

    // ==========================
    // TEACHERS
    // ==========================

    public function getTeachers(): void
    {
        header('Content-Type: application/json');
        $service = new Facilitators();
        $records = $service->getAllTeachers();

        echo json_encode([
            'success' => true,
            'data'    => $records,
            'records' => $records
        ]);
    }

    public function createTeacher(): void
    {
        header('Content-Type: application/json');

        $raw       = $this->getRequestData();
        $firstName = trim((string)($raw['first_name'] ?? ''));
        $lastName  = trim((string)($raw['last_name'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'First name and last name are required.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->addTeacher($firstName, $lastName)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to add teacher.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Teacher added.']);
    }

    public function updateTeacher(): void
    {
        header('Content-Type: application/json');

        $raw       = $this->getRequestData();
        $teacherId = (int)($raw['teacher_id'] ?? $raw['id'] ?? 0);
        $firstName = trim((string)($raw['first_name'] ?? ''));
        $lastName  = trim((string)($raw['last_name'] ?? ''));

        if ($teacherId <= 0 || $firstName === '' || $lastName === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid teacher ID, first name, and last name are required.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->updateTeacher($teacherId, $firstName, $lastName)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update teacher.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Teacher updated.']);
    }

    public function deleteTeacher(): void
    {
        header('Content-Type: application/json');

        $raw       = $this->getRequestData();
        $teacherId = (int)($raw['teacher_id'] ?? $raw['id'] ?? 0);

        if ($teacherId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid teacher ID.']);
            return;
        }

        $service = new Facilitators();
        if (!$service->deleteTeacher($teacherId)) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Unable to delete teacher. They may still be assigned to class sessions.'
            ]);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Teacher deleted.']);
    }
}