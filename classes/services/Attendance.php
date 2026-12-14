<?php
declare(strict_types=1);

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Attendance extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getByDate(string $date): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    m.member_id,
                    m.first_name,
                    COALESCE(m.middle_name, '') AS middle_name,
                    m.last_name,
                    COALESCE(m.community, '') AS community,
                    COALESCE(m.cell_leader, '') AS cell_leader,
                    (ma.attendance_id IS NOT NULL) AS is_present
                FROM members m
                LEFT JOIN member_attendance ma
                    ON ma.member_id = m.member_id
                   AND ma.attendance_date = :attendance_date
                WHERE m.status = 'Approved'
                ORDER BY m.last_name ASC, m.first_name ASC, m.member_id ASC
            ");
            $stmt->bindValue(':attendance_date', $date, PDO::PARAM_STR);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row['member_id'] = (int)$row['member_id'];
                $row['is_present'] = filter_var($row['is_present'], FILTER_VALIDATE_BOOLEAN);
            }
            unset($row);

            return $rows;
        } catch (PDOException $e) {
            error_log('Fetch daily attendance error: ' . $e->getMessage());
            return [];
        }
    }

    public function saveByDate(string $date, array $memberIds): bool
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', $memberIds),
                fn(int $id): bool => $id > 0
            )));

            $pgArray = '{' . implode(',', $cleanIds) . '}';

            $stmt = $this->pdo->prepare("
                SELECT save_member_attendance(
                    :p_attendance_date::DATE,
                    :p_member_ids::INT[]
                )
            ");
            $stmt->bindValue(':p_attendance_date', $date, PDO::PARAM_STR);
            $stmt->bindValue(':p_member_ids', $pgArray, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Save daily attendance error: ' . $e->getMessage());
            return false;
        }
    }
}