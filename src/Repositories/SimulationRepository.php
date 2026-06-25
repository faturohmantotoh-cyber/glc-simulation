<?php
/**
 * Simulation Repository
 * Data access layer for Simulation entities
 */

namespace App\Repositories;

use App\Database\Database;
use PDO;

class SimulationRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(array $data): string
    {
        $uuid = $this->generateUUID();
        $sql = "INSERT INTO simulations (uuid, plant_id, user_id, year, month, duration_months, 
                simulation_type, available_time, demand, cycle_time, efficiency, stations, oee, 
                spm, stroke_per_unit, tact_time, capacity, loading, glc_ratio, status, parameters, results)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $uuid,
            $data['plant_id'] ?? null,
            $data['user_id'] ?? null,
            $data['year'],
            $data['month'],
            $data['duration_months'] ?? 1,
            $data['simulation_type'],
            $data['available_time'],
            $data['demand'],
            $data['cycle_time'],
            $data['efficiency'],
            $data['stations'] ?? 1,
            $data['oee'] ?? 1,
            $data['spm'] ?? null,
            $data['stroke_per_unit'] ?? 1,
            $data['tact_time'],
            $data['capacity'],
            $data['loading'],
            $data['glc_ratio'],
            $data['status'],
            json_encode($data['parameters'] ?? []),
            json_encode($data['results'] ?? [])
        ]);
        
        return $uuid;
    }

    public function getByUUID(string $uuid): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM simulations WHERE uuid = ?");
        $stmt->execute([$uuid]);
        $result = $stmt->fetch();
        
        if ($result) {
            $result['parameters'] = json_decode($result['parameters'] ?? '[]', true);
            $result['results'] = json_decode($result['results'] ?? '[]', true);
        }
        
        return $result ?: null;
    }

    public function getByFilter(array $filters = []): array
    {
        $sql = "SELECT s.*, p.name as plant_name FROM simulations s 
                LEFT JOIN plants p ON s.plant_id = p.id WHERE 1=1";
        $params = [];

        if (!empty($filters['plant_id'])) {
            $sql .= " AND s.plant_id = ?";
            $params[] = $filters['plant_id'];
        }
        if (!empty($filters['year'])) {
            $sql .= " AND s.year = ?";
            $params[] = $filters['year'];
        }
        if (!empty($filters['month'])) {
            $sql .= " AND s.month = ?";
            $params[] = $filters['month'];
        }
        if (!empty($filters['simulation_type'])) {
            $sql .= " AND s.simulation_type = ?";
            $params[] = $filters['simulation_type'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= " AND s.user_id = ?";
            $params[] = $filters['user_id'];
        }

        $sql .= " ORDER BY s.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        foreach ($results as &$result) {
            $result['parameters'] = json_decode($result['parameters'] ?? '[]', true);
            $result['results'] = json_decode($result['results'] ?? '[]', true);
        }

        return $results;
    }

    public function getAggregatedData(array $filters = []): array
    {
        $sql = "SELECT p.name as plant, COUNT(*) as total_simulations,
                AVG(s.capacity) as avg_capacity, AVG(s.demand) as avg_demand,
                AVG(s.glc_ratio) as avg_glc_ratio, AVG(s.efficiency) as avg_efficiency,
                AVG(s.oee) as avg_oee
                FROM simulations s
                LEFT JOIN plants p ON s.plant_id = p.id WHERE 1=1";
        $params = [];

        if (!empty($filters['plant_id'])) {
            $sql .= " AND s.plant_id = ?";
            $params[] = $filters['plant_id'];
        }
        if (!empty($filters['year'])) {
            $sql .= " AND s.year = ?";
            $params[] = $filters['year'];
        }
        if (!empty($filters['month'])) {
            $sql .= " AND s.month = ?";
            $params[] = $filters['month'];
        }

        $sql .= " GROUP BY p.name ORDER BY p.name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function delete(string $uuid): bool
    {
        $stmt = $this->db->prepare("DELETE FROM simulations WHERE uuid = ?");
        return $stmt->execute([$uuid]);
    }

    private function generateUUID(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
