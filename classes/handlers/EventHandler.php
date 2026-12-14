<?php
declare(strict_types=1);

namespace Handlers;

use DateTime;
use Services\Events;

class EventHandler
{
    public function getEvents(): void
    {
        header('Content-Type: application/json');

        $service = new Events();
        $events = $service->getAll();

        echo json_encode([
            'success' => true,
            'events'  => $events
        ]);
    }

    public function addEvent(): void
    {
        header('Content-Type: application/json');

        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $title = trim((string)($data['event_title'] ?? ''));
        $date  = trim((string)($data['event_date'] ?? ''));
        $time  = trim((string)($data['event_time'] ?? ''));
        $place = trim((string)($data['location'] ?? ''));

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
    public function deleteEvent(): void
    {
        header('Content-Type: application/json');
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $eventId = (int)($data['event_id'] ?? 0);
        if ($eventId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid event ID.']);
            return;
        }

        $service = new Events();
        if (!$service->delete($eventId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete event.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Event deleted successfully.']);
    }

    public function updateEvent(): void
    {
        header('Content-Type: application/json');

        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $eventId = (int)($data['event_id'] ?? 0);
        $title   = trim((string)($data['event_title'] ?? ''));
        $date    = trim((string)($data['event_date'] ?? ''));
        $time    = trim((string)($data['event_time'] ?? ''));
        $place   = trim((string)($data['location'] ?? ''));

        if ($eventId <= 0 || $title === '' || $date === '' || $time === '' || $place === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid event ID and all event fields are required.']);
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
        if (!$service->update($eventId, $title, $date, $time, $place)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update event.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Event updated successfully.']);
    }
}