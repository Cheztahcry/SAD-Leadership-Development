<?php
declare(strict_types=1);

namespace Handlers;

use DateTime;
use Services\Attendance;

class AttendanceHandler
{
    private function getRequestData(): array
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        return is_array($json) ? $json : $_POST;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    public function getAttendance(): void
    {
        header('Content-Type: application/json');

        $date = trim((string)($_GET['date'] ?? $_GET['d'] ?? date('Y-m-d')));
        if (!$this->isValidDate($date)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid date format. Expected YYYY-MM-DD.'
            ]);
            return;
        }

        $service = new Attendance();
        $records = $service->getByDate($date);
        $presentCount = count(array_filter($records, fn(array $r): bool => $r['is_present']));

        echo json_encode([
            'success'       => true,
            'date'          => $date,
            'records'       => $records,
            'present_count' => $presentCount,
            'total_count'   => count($records),
        ]);
    }

    public function saveAttendance(): void
    {
        header('Content-Type: application/json');

        $data = $this->getRequestData();
        $date = trim((string)($data['date'] ?? $data['d'] ?? ''));

        if (!$this->isValidDate($date)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Valid date (YYYY-MM-DD) is required.'
            ]);
            return;
        }

        $memberIds = $data['member_ids'] ?? [];
        if (!is_array($memberIds)) {
            $memberIds = [];
        }

        $service = new Attendance();
        if (!$service->saveByDate($date, $memberIds)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save attendance.'
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Attendance saved successfully.'
        ]);
    }
}