<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Events extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT event_id, title, date, time, place
                FROM events
                ORDER BY date ASC, event_id ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Fetch events error: " . $e->getMessage());
            return [];
        }
    }

    public function create(string $title, string $date, string $time, string $place): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT create_event(
                    :p_title::VARCHAR,
                    :p_date::DATE,
                    :p_time::TIME,
                    :p_place::VARCHAR
                )"
            );
            $stmt->bindValue(':p_title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':p_date', $date, PDO::PARAM_STR);
            $stmt->bindValue(':p_time', $time, PDO::PARAM_STR);
            $stmt->bindValue(':p_place', $place, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Create event error: " . $e->getMessage());
            return false;
        }
    }
    public function delete(int $eventId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_event(:p_event_id::INT)");
            $stmt->bindValue(':p_event_id', $eventId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete event error: " . $e->getMessage());
            return false;
        }
    }

    public function update(int $eventId, string $title, string $date, string $time, string $place): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT update_event(
                    :p_event_id::INT,
                    :p_title::VARCHAR,
                    :p_date::DATE,
                    :p_time::TIME,
                    :p_place::VARCHAR
                )"
            );
            $stmt->bindValue(':p_event_id', $eventId, PDO::PARAM_INT);
            $stmt->bindValue(':p_title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':p_date', $date, PDO::PARAM_STR);
            $stmt->bindValue(':p_time', $time, PDO::PARAM_STR);
            $stmt->bindValue(':p_place', $place, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update event error: " . $e->getMessage());
            return false;
        }
    }
}