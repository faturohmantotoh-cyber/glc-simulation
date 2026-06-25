<?php
/**
 * Database Connection Manager
 * Supports SQLite and MySQL
 */

namespace App\Database;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;
    private static array $config;

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            self::$instance = self::createConnection();
        }
        return self::$instance;
    }

    private static function createConnection(): PDO
    {
        $type = self::$config['type'] ?? 'sqlite';
        
        try {
            switch ($type) {
                case 'sqlite':
                    $path = self::$config['sqlite']['path'] ?? __DIR__ . '/../../database/glc_simulator.db';
                    $dir = dirname($path);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $pdo = new PDO("sqlite:$path");
                    break;
                    
                case 'mysql':
                    $mysql = self::$config['mysql'];
                    $dsn = sprintf(
                        "mysql:host=%s;port=%d;dbname=%s;charset=%s",
                        $mysql['host'],
                        $mysql['port'],
                        $mysql['database'],
                        $mysql['charset']
                    );
                    $pdo = new PDO($dsn, $mysql['username'], $mysql['password']);
                    break;
                    
                default:
                    throw new \Exception("Unsupported database type: $type");
            }
            
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            return $pdo;
            
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw $e;
        }
    }

    public static function close(): void
    {
        self::$instance = null;
    }
}
