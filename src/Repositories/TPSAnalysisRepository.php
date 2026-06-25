<?php
/**
 * TPS Analysis Repository
 * Data access layer for TPS Analysis entities
 */

namespace App\Repositories;

use App\Database\Database;
use PDO;

class TPSAnalysisRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(array $data): string
    {
        $uuid = $this->generateUUID();
        $sql = "INSERT INTO tps_analysis (uuid, plant_id, user_id, year, month, analysis_type,
                waste_analysis, jit_metrics, jidoka_metrics, kaizen_metrics, visual_management,
                heijunka_metrics, problem_solving, maturity_score, maturity_level, parameters, results)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $uuid,
            $data['plant_id'] ?? null,
            $data['user_id'] ?? null,
            $data['year'],
            $data['month'],
            $data['analysis_type'],
            json_encode($data['waste_analysis'] ?? []),
            json_encode($data['jit_metrics'] ?? []),
            json_encode($data['jidoka_metrics'] ?? []),
            json_encode($data['kaizen_metrics'] ?? []),
            json_encode($data['visual_management'] ?? []),
            json_encode($data['heijunka_metrics'] ?? []),
            json_encode($data['problem_solving'] ?? []),
            $data['maturity_score'] ?? null,
            $data['maturity_level'] ?? null,
            json_encode($data['parameters'] ?? []),
            json_encode($data['results'] ?? [])
        ]);
        
        return $uuid;
    }

    public function getByUUID(string $uuid): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM tps_analysis WHERE uuid = ?");
        $stmt->execute([$uuid]);
        $result = $stmt->fetch();
        
        if ($result) {
            $result['waste_analysis'] = json_decode($result['waste_analysis'] ?? '[]', true);
            $result['jit_metrics'] = json_decode($result['jit_metrics'] ?? '[]', true);
            $result['jidoka_metrics'] = json_decode($result['jidoka_metrics'] ?? '[]', true);
            $result['kaizen_metrics'] = json_decode($result['kaizen_metrics'] ?? '[]', true);
            $result['visual_management'] = json_decode($result['visual_management'] ?? '[]', true);
            $result['heijunka_metrics'] = json_decode($result['heijunka_metrics'] ?? '[]', true);
            $result['problem_solving'] = json_decode($result['problem_solving'] ?? '[]', true);
            $result['parameters'] = json_decode($result['parameters'] ?? '[]', true);
            $result['results'] = json_decode($result['results'] ?? '[]', true);
        }
        
        return $result ?: null;
    }

    public function getByFilter(array $filters = []): array
    {
        $sql = "SELECT t.*, p.name as plant_name FROM tps_analysis t 
                LEFT JOIN plants p ON t.plant_id = p.id WHERE 1=1";
        $params = [];

        if (!empty($filters['plant_id'])) {
            $sql .= " AND t.plant_id = ?";
            $params[] = $filters['plant_id'];
        }
        if (!empty($filters['year'])) {
            $sql .= " AND t.year = ?";
            $params[] = $filters['year'];
        }
        if (!empty($filters['month'])) {
            $sql .= " AND t.month = ?";
            $params[] = $filters['month'];
        }
        if (!empty($filters['analysis_type'])) {
            $sql .= " AND t.analysis_type = ?";
            $params[] = $filters['analysis_type'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= " AND t.user_id = ?";
            $params[] = $filters['user_id'];
        }

        $sql .= " ORDER BY t.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        foreach ($results as &$result) {
            $result['waste_analysis'] = json_decode($result['waste_analysis'] ?? '[]', true);
            $result['jit_metrics'] = json_decode($result['jit_metrics'] ?? '[]', true);
            $result['jidoka_metrics'] = json_decode($result['jidoka_metrics'] ?? '[]', true);
            $result['kaizen_metrics'] = json_decode($result['kaizen_metrics'] ?? '[]', true);
            $result['visual_management'] = json_decode($result['visual_management'] ?? '[]', true);
            $result['heijunka_metrics'] = json_decode($result['heijunka_metrics'] ?? '[]', true);
            $result['problem_solving'] = json_decode($result['problem_solving'] ?? '[]', true);
            $result['parameters'] = json_decode($result['parameters'] ?? '[]', true);
            $result['results'] = json_decode($result['results'] ?? '[]', true);
        }

        return $results;
    }

    public function getLatestMaturity(array $filters = []): ?array
    {
        $sql = "SELECT maturity_score, maturity_level FROM tps_analysis WHERE maturity_score IS NOT NULL";
        $params = [];

        if (!empty($filters['plant_id'])) {
            $sql .= " AND plant_id = ?";
            $params[] = $filters['plant_id'];
        }

        $sql .= " ORDER BY created_at DESC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public function delete(string $uuid): bool
    {
        $stmt = $this->db->prepare("DELETE FROM tps_analysis WHERE uuid = ?");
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
