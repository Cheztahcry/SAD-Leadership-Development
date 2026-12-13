<?php

namespace Services;

use Cores\DataBase;
use PDO;
use PDOException;

class Members extends DataBase
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT
                    m.member_id,
                    m.first_name,
                    COALESCE(m.middle_name, '') AS middle_name,
                    m.last_name,
                    m.gender,
                    m.birthday,
                    COALESCE(m.cell_leader, '') AS cell_leader,
                    m.leader_id,
                    COALESCE(nl.first_name || ' ' || nl.last_name, '') AS network_leader,
                    COALESCE(m.community, '') AS community,
                    COALESCE(m.phone, '') AS phone,
                    COALESCE(m.messenger, '') AS messenger,
                    COALESCE(m.email, '') AS email,
                    m.registered_at,
                    m.status,
                    m.created_at
                FROM members m
                LEFT JOIN network_leaders nl ON nl.leader_id = m.leader_id
                WHERE m.status = 'Approved'
                ORDER BY m.registered_at DESC, m.member_id DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Fetch all members error: ' . $e->getMessage());
            return [];
        }
    }

    public function search(array $filters): array
    {
        $perPage = max(1, min(100, (int)($filters['per_page'] ?? 10)));
        $page = max(1, (int)($filters['page'] ?? 1));

        try {
            $q = trim((string)($filters['q'] ?? ''));
            $community = trim((string)($filters['community'] ?? ''));
            $cellLeader = trim((string)($filters['cell_leader'] ?? ''));
            $networkLeader = trim((string)($filters['network_leader'] ?? ''));
            $birthday = trim((string)($filters['birthday'] ?? ''));
            $gender = trim((string)($filters['gender'] ?? ''));

            $sortMap = [
                'registered'     => 'm.registered_at',
                'name'           => 'm.last_name',
                'surname'        => 'm.last_name',
                'firstname'      => 'm.first_name',
                'birthday'       => 'm.birthday',
                'community'      => 'm.community',
                'cell_leader'    => 'm.cell_leader',
                'network_leader' => 'nl.last_name',
            ];
            $sortCol = $sortMap[$filters['sort'] ?? 'registered'] ?? 'm.registered_at';
            $direction = strtolower((string)($filters['direction'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

            $offset = ($page - 1) * $perPage;
            $where = ["m.status = 'Approved'"];
            $params = [];

            if ($q !== '') {
                $where[] = "(
                    m.first_name ILIKE :q OR
                    COALESCE(m.middle_name, '') ILIKE :q OR
                    m.last_name ILIKE :q OR
                    COALESCE(m.cell_leader, '') ILIKE :q OR
                    COALESCE(nl.first_name || ' ' || nl.last_name, '') ILIKE :q OR
                    COALESCE(m.community, '') ILIKE :q OR
                    COALESCE(m.phone, '') ILIKE :q OR
                    COALESCE(m.email, '') ILIKE :q
                )";
                $params[':q'] = '%' . $q . '%';
            }

            if ($community !== '') {
                $where[] = "m.community = :community";
                $params[':community'] = $community;
            }

            if ($cellLeader !== '') {
                $where[] = "m.cell_leader = :cell_leader";
                $params[':cell_leader'] = $cellLeader;
            }

            if ($networkLeader !== '') {
                $where[] = "(m.leader_id::TEXT = :network_leader OR (nl.first_name || ' ' || nl.last_name) = :network_leader)";
                $params[':network_leader'] = $networkLeader;
            }

            if ($birthday !== '') {
                $where[] = "m.birthday = :birthday";
                $params[':birthday'] = $birthday;
            }

            if ($gender !== '') {
                $where[] = "m.gender = :gender";
                $params[':gender'] = $gender;
            }

            $whereSql = 'WHERE ' . implode(' AND ', $where);

            $countSql = "
                SELECT COUNT(*)
                FROM members m
                LEFT JOIN network_leaders nl ON nl.leader_id = m.leader_id
                {$whereSql}
            ";
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
            $pages = max(1, (int)ceil($total / $perPage));
            if ($page > $pages) {
                $page = $pages;
                $offset = ($page - 1) * $perPage;
            }

            $dataSql = "
                SELECT
                    m.member_id AS id,
                    m.first_name AS firstname,
                    COALESCE(m.middle_name, '') AS middle_name,
                    m.last_name AS surname,
                    m.gender,
                    m.birthday,
                    COALESCE(m.cell_leader, '') AS cell_leader,
                    m.leader_id,
                    COALESCE(nl.first_name || ' ' || nl.last_name, '') AS network_leader,
                    COALESCE(m.community, '') AS community,
                    COALESCE(m.phone, '') AS phone,
                    COALESCE(m.email, '') AS email,
                    COALESCE(m.messenger, '') AS messenger,
                    m.registered_at
                FROM members m
                LEFT JOIN network_leaders nl ON nl.leader_id = m.leader_id
                {$whereSql}
                ORDER BY {$sortCol} {$direction}, m.member_id DESC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->pdo->prepare($dataSql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'records' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'total'   => $total,
                'page'    => $page,
                'pages'   => $pages,
            ];
        } catch (PDOException $e) {
            error_log('Search members error: ' . $e->getMessage());
            return [
                'records' => [],
                'total'   => 0,
                'page'    => $page,
                'pages'   => 1,
            ];
        }
    }

    public function create(array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT register_member(
                    :first_name,
                    :middle_name,
                    :last_name,
                    :gender,
                    :birthday,
                    :cell_leader,
                    :leader_id,
                    :community,
                    :phone,
                    :messenger,
                    :email,
                    :registered_at
                )
            ");

            $leaderId = (int)($data['leader_id'] ?? 0);

            $stmt->bindValue(':first_name', trim((string)$data['first_name']));
            $stmt->bindValue(':middle_name', trim((string)($data['middle_name'] ?? '')));
            $stmt->bindValue(':last_name', trim((string)$data['last_name']));
            $stmt->bindValue(':gender', trim((string)$data['gender']));
            $stmt->bindValue(':birthday', trim((string)$data['birthday']));
            $stmt->bindValue(':cell_leader', trim((string)($data['cell_leader'] ?? '')));
            if ($leaderId > 0) {
                $stmt->bindValue(':leader_id', $leaderId, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':leader_id', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':community', trim((string)($data['community'] ?? '')));
            $stmt->bindValue(':phone', trim((string)($data['phone'] ?? '')));
            $stmt->bindValue(':messenger', trim((string)($data['messenger'] ?? '')));
            $stmt->bindValue(':email', trim((string)($data['email'] ?? '')));
            $stmt->bindValue(':registered_at', !empty($data['registered_at']) ? $data['registered_at'] : date('Y-m-d'));

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Register member error: ' . $e->getMessage());
            return false;
        }
    }

    public function update(int $memberId, array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT update_member(
                    :member_id,
                    :first_name,
                    :middle_name,
                    :last_name,
                    :gender,
                    :birthday,
                    :cell_leader,
                    :leader_id,
                    :community,
                    :phone,
                    :messenger,
                    :email,
                    :registered_at
                )
            ");

            $leaderId = (int)($data['leader_id'] ?? 0);

            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->bindValue(':first_name', trim((string)$data['first_name']));
            $stmt->bindValue(':middle_name', trim((string)($data['middle_name'] ?? '')));
            $stmt->bindValue(':last_name', trim((string)$data['last_name']));
            $stmt->bindValue(':gender', trim((string)$data['gender']));
            $stmt->bindValue(':birthday', trim((string)$data['birthday']));
            $stmt->bindValue(':cell_leader', trim((string)($data['cell_leader'] ?? '')));
            if ($leaderId > 0) {
                $stmt->bindValue(':leader_id', $leaderId, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':leader_id', null, PDO::PARAM_NULL);
            }
            $stmt->bindValue(':community', trim((string)($data['community'] ?? '')));
            $stmt->bindValue(':phone', trim((string)($data['phone'] ?? '')));
            $stmt->bindValue(':messenger', trim((string)($data['messenger'] ?? '')));
            $stmt->bindValue(':email', trim((string)($data['email'] ?? '')));
            $stmt->bindValue(':registered_at', !empty($data['registered_at']) ? $data['registered_at'] : date('Y-m-d'));

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Update member error: ' . $e->getMessage());
            return false;
        }
    }

    public function delete(int $memberId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT delete_member(:member_id)");
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Delete member error: ' . $e->getMessage());
            return false;
        }
    }

    public function getAllNetworkLeaders(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT leader_id, first_name, last_name
                FROM network_leaders
                ORDER BY last_name ASC, first_name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Fetch network leaders error: ' . $e->getMessage());
            return [];
        }
    }

    public function getPending(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT
                    m.member_id,
                    m.first_name,
                    COALESCE(m.middle_name, '') AS middle_name,
                    m.last_name,
                    m.gender,
                    m.birthday,
                    COALESCE(m.cell_leader, '') AS cell_leader,
                    m.leader_id,
                    COALESCE(nl.first_name || ' ' || nl.last_name, 'Unassigned') AS network_leader,
                    COALESCE(m.community, '') AS community,
                    COALESCE(m.phone, '') AS phone,
                    COALESCE(m.messenger, '') AS messenger,
                    COALESCE(m.email, '') AS email,
                    m.registered_at,
                    m.created_at
                FROM members m
                LEFT JOIN network_leaders nl ON nl.leader_id = m.leader_id
                WHERE m.status = 'Pending'
                ORDER BY m.created_at ASC, m.member_id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Fetch pending members error: ' . $e->getMessage());
            return [];
        }
    }

    public function approve(int $memberId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT approve_member(:member_id::INT)");
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Approve member error: ' . $e->getMessage());
            return false;
        }
    }

    public function reject(int $memberId): bool
    {
        try {
            $stmt = $this->pdo->prepare("SELECT reject_member(:member_id::INT)");
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Reject member error: ' . $e->getMessage());
            return false;
        }
    }
}