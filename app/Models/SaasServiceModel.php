<?php

namespace App\Models;

use CodeIgniter\Model;

class SaasServiceModel extends Model
{
    protected $table      = 'saas_services';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title',
        'slug',
        'short_description',
        'description',
        'category',
        'price_label',
        'icon',
        'image',
        'website_url',
        'status',
        'display_order',
    ];

    private static bool $schemaChecked = false;

    public function ensureTable(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            db_connect()->query("CREATE TABLE IF NOT EXISTS saas_services (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                short_description VARCHAR(500) DEFAULT NULL,
                description TEXT,
                category VARCHAR(255) DEFAULT '',
                price_label VARCHAR(100) DEFAULT '',
                icon VARCHAR(255) DEFAULT 'fas fa-rocket',
                image VARCHAR(500) DEFAULT NULL,
                website_url VARCHAR(500) NOT NULL,
                status VARCHAR(20) DEFAULT 'active',
                display_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            // Table may already exist or DB user may lack DDL privileges.
        }
    }

    public function active(int $limit = 200): array
    {
        $this->ensureTable();

        return $this->where('status', 'active')
            ->orderBy('display_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }

    public function findBySlugOrId(string $slugOrId): ?array
    {
        $this->ensureTable();

        if (ctype_digit($slugOrId)) {
            return $this->find((int) $slugOrId);
        }

        return $this->where('slug', $slugOrId)->first();
    }
}
