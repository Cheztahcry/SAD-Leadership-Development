<?php
namespace Handlers;

use Services\Facilitators;

class FacilitatorHandler {
    public function createNetworkLeader(): void
    {
        AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');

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

    public function createTeacher(): void
    {
        AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');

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
}
