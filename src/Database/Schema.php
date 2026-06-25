<?php
/**
 * Database Schema Migration
 * Creates and manages database tables
 */

namespace App\Database;

use PDO;

class Schema
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function migrate(): void
    {
        $this->createUsersTable();
        $this->createPlantsTable();
        $this->createSimulationsTable();
        $this->createTPSAnalysisTable();
        $this->createSettingsTable();
    }

    private function createUsersTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
            $sql = str_replace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', $sql);
        }
        
        $this->db->exec($sql);
    }

    private function createPlantsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS plants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) UNIQUE,
            location VARCHAR(100),
            description TEXT,
            is_active BOOLEAN DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
            $sql = str_replace('BOOLEAN DEFAULT 1', 'TINYINT(1) DEFAULT 1', $sql);
            $sql = str_replace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', $sql);
        }
        
        $this->db->exec($sql);
    }

    private function createSimulationsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS simulations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            uuid VARCHAR(36) UNIQUE NOT NULL,
            plant_id INTEGER,
            user_id INTEGER,
            year INTEGER NOT NULL,
            month INTEGER NOT NULL,
            duration_months INTEGER DEFAULT 1,
            simulation_type VARCHAR(50) NOT NULL,
            available_time DECIMAL(10,2),
            demand DECIMAL(10,2),
            cycle_time DECIMAL(10,2),
            efficiency DECIMAL(5,4),
            stations INTEGER DEFAULT 1,
            oee DECIMAL(5,4),
            spm DECIMAL(10,2),
            stroke_per_unit INTEGER DEFAULT 1,
            tact_time DECIMAL(10,2),
            capacity DECIMAL(10,2),
            loading DECIMAL(10,2),
            glc_ratio DECIMAL(10,4),
            status VARCHAR(20),
            parameters JSON,
            results JSON,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (plant_id) REFERENCES plants(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )";
        
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
            $sql = str_replace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', $sql);
            $sql = str_replace('JSON', 'JSON', $sql);
        } else {
            $sql = str_replace('JSON', 'TEXT', $sql);
        }
        
        $this->db->exec($sql);
    }

    private function createTPSAnalysisTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS tps_analysis (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            uuid VARCHAR(36) UNIQUE NOT NULL,
            plant_id INTEGER,
            user_id INTEGER,
            year INTEGER NOT NULL,
            month INTEGER NOT NULL,
            analysis_type VARCHAR(50) NOT NULL,
            waste_analysis JSON,
            jit_metrics JSON,
            jidoka_metrics JSON,
            kaizen_metrics JSON,
            visual_management JSON,
            heijunka_metrics JSON,
            problem_solving JSON,
            maturity_score DECIMAL(5,2),
            maturity_level VARCHAR(20),
            parameters JSON,
            results JSON,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (plant_id) REFERENCES plants(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )";
        
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
            $sql = str_replace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', $sql);
            $sql = str_replace('JSON', 'JSON', $sql);
        } else {
            $sql = str_replace('JSON', 'TEXT', $sql);
        }
        
        $this->db->exec($sql);
    }

    private function createSettingsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key_name VARCHAR(100) UNIQUE NOT NULL,
            value TEXT,
            description TEXT,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
            $sql = str_replace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', $sql);
        }
        
        $this->db->exec($sql);
    }

    public function seedDefaultData(): void
    {
        // Seed default plants if empty
        $stmt = $this->db->query("SELECT COUNT(*) FROM plants");
        if ($stmt->fetchColumn() == 0) {
            $defaultPlants = [
                ['Plant A - Assembly', 'PLA-001', 'Assembly Line 1'],
                ['Plant B - Paint Shop', 'PLB-002', 'Paint Shop Area'],
                ['Plant C - Welding', 'PLC-003', 'Welding Workshop'],
                ['Plant D - Press Shop', 'PLD-004', 'Press Shop'],
                ['Plant E - Engine Assembly', 'PLE-005', 'Engine Assembly Line']
            ];
            
            $stmt = $this->db->prepare("INSERT INTO plants (name, code, description) VALUES (?, ?, ?)");
            foreach ($defaultPlants as $plant) {
                $stmt->execute($plant);
            }
        }
    }
}
