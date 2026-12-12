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
}
?>