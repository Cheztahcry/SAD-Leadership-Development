<?php

namespace Handlers;

use Services\Members;

class MemberHandler
{
    private function getRequestData(): array
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        return is_array($json) ? $json : $_POST;
    }

    private function normalizeMemberPayload(array $data): array
    {
        $genderRaw = trim((string)($data['gender'] ?? ''));
        $genderMap = [
            'M'      => 'Male',
            'Male'   => 'Male',
            'F'      => 'Female',
            'Female' => 'Female',
        ];

        return [
            'first_name'    => trim((string)($data['first_name'] ?? $data['firstname'] ?? '')),
            'middle_name'   => trim((string)($data['middle_name'] ?? '')),
            'last_name'     => trim((string)($data['surname'] ?? $data['last_name'] ?? '')),
            'gender'        => $genderMap[$genderRaw] ?? '',
            'birthday'      => trim((string)($data['birthday'] ?? '')),
            'cell_leader'   => trim((string)($data['cell_leader'] ?? '')),
            'leader_id'     => (int)($data['leader_id'] ?? $data['network_leader'] ?? 0),
            'community'     => trim((string)($data['community'] ?? '')),
            'phone'         => trim((string)($data['phone'] ?? '')),
            'messenger'     => trim((string)($data['messenger'] ?? '')),
            'email'         => trim((string)($data['email'] ?? '')),
            'registered_at' => trim((string)($data['registered_at'] ?? date('Y-m-d'))),
        ];
    }

    public function getMembers(): void
    {
        header('Content-Type: application/json');
        $service = new Members();
        echo json_encode($service->search($_GET));
    }

    public function createMember(): void
    {
        header('Content-Type: application/json');
        $payload = $this->normalizeMemberPayload($this->getRequestData());

        if ($payload['first_name'] === '' || $payload['last_name'] === '' || $payload['gender'] === '' || $payload['birthday'] === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Surname, First Name, Gender, and Birthday are required.'
            ]);
            return;
        }

        if ($payload['email'] !== '' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ]);
            return;
        }

        $service = new Members();
        if (!$service->create($payload)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to register member.'
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Member registered successfully.'
        ]);
    }

    public function updateMember(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $memberId = (int)($raw['member_id'] ?? $raw['id'] ?? 0);
        $payload = $this->normalizeMemberPayload($raw);

        if ($memberId <= 0 || $payload['first_name'] === '' || $payload['last_name'] === '' || $payload['gender'] === '' || $payload['birthday'] === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid member ID or missing required fields.'
            ]);
            return;
        }

        $service = new Members();
        if (!$service->update($memberId, $payload)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update member.'
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Member updated successfully.'
        ]);
    }

    public function deleteMember(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $memberId = (int)($raw['member_id'] ?? $raw['id'] ?? 0);

        if ($memberId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid member ID.']);
            return;
        }

        $service = new Members();
        if (!$service->delete($memberId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete member.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Member deleted successfully.']);
    }

    public function getNetworkLeaders(): void
    {
        header('Content-Type: application/json');
        $service = new Members();
        echo json_encode([
            'success' => true,
            'data'    => $service->getAllNetworkLeaders()
        ]);
    }
    public function getPendingMembers(): void
    {
        header('Content-Type: application/json');
        $service = new Members();
        echo json_encode([
            'success' => true,
            'records' => $service->getPending()
        ]);
    }

    public function approveMember(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $memberId = (int)($raw['member_id'] ?? $raw['id'] ?? 0);

        if ($memberId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid member ID.']);
            return;
        }

        $service = new Members();
        if (!$service->approve($memberId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to approve registration.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Member registration approved.']);
    }

    public function rejectMember(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $memberId = (int)($raw['member_id'] ?? $raw['id'] ?? 0);

        if ($memberId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid member ID.']);
            return;
        }

        $service = new Members();
        if (!$service->reject($memberId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to reject registration.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Member registration rejected.']);
    }
}