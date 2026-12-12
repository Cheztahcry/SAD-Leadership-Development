<?php
declare(strict_types=1);

namespace Handlers;

use DateTime;
use Services\Events;

class EventHandler
{
    public function addEvent(): void
    {
        AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $title = trim($_POST['title'] ?? '');
        $date  = trim($_POST['date'] ?? '');
        $time  = trim($_POST['time'] ?? '');
        $place = trim($_POST['place'] ?? '');

        if ($title === '' || $date === '' || $time === '' || $place === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'All event fields are required.']);
            return;
        }

        if (!$this->isValidDate($date)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid date format. Expected YYYY-MM-DD.']);
            return;
        }

        if (!$this->isValidTime($time)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid time format. Expected HH:MM or HH:MM:SS.']);
            return;
        }

        $service = new Events();
        if (!$service->create($title, $date, $time, $place)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create event.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Event created successfully.']);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function isValidTime(string $time): bool
    {
        foreach (['H:i', 'H:i:s'] as $format) {
            $parsed = DateTime::createFromFormat($format, $time);
            if ($parsed !== false && $parsed->format($format) === $time) {
                return true;
            }
        }
        return false;
    }
}