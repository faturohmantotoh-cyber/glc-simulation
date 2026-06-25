<?php
/**
 * GLC-SIMULATOR Configuration
 * Global Standard Configuration Management
 */

return [
    'app' => [
        'name' => 'GLC-SIMULATOR',
        'version' => '2.0.0',
        'environment' => $_ENV['APP_ENV'] ?? 'production',
        'timezone' => 'UTC',
        'locale' => 'en',
        'supported_locales' => ['en', 'id', 'ja', 'zh'],
    ],
    
    'database' => [
        'type' => $_ENV['DB_TYPE'] ?? 'sqlite',
        'sqlite' => [
            'path' => __DIR__ . '/../database/glc_simulator.db',
        ],
        'mysql' => [
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'port' => $_ENV['DB_PORT'] ?? 3306,
            'database' => $_ENV['DB_NAME'] ?? 'glc_simulator',
            'username' => $_ENV['DB_USER'] ?? 'root',
            'password' => $_ENV['DB_PASS'] ?? '',
            'charset' => 'utf8mb4',
        ],
    ],
    
    'security' => [
        'session_name' => 'GLC_SESSION',
        'session_lifetime' => 3600,
        'password_min_length' => 8,
        'enable_csrf' => true,
    ],
    
    'api' => [
        'rate_limit' => 100,
        'rate_limit_period' => 60,
        'api_key_required' => false,
    ],
    
    'tps' => [
        'benchmarks' => [
            'oee_world_class' => 85,
            'oee_good' => 70,
            'fpy_world_class' => 99,
            'fpy_good' => 95,
            'inventory_turns_world_class' => 12,
            'inventory_turns_good' => 8,
            'lead_time_world_class' => 480, // minutes (1 week)
            'lead_time_good' => 1440, // minutes (3 days)
            'changeover_world_class' => 10, // minutes
            'changeover_good' => 30,
            '5s_world_class' => 90,
            '5s_good' => 80,
            'suggestion_participation_world_class' => 70,
            'suggestion_participation_good' => 50,
        ],
    ],
    
    'export' => [
        'formats' => ['csv', 'xlsx', 'json'],
        'max_rows' => 10000,
    ],
];
