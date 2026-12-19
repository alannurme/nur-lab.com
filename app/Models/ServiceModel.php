<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceModel extends Model
{
    protected $table      = 'services';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function active(int $limit = 100): array
    {
        $loader = function (): array {
            return $this->where('status', 'active')
                ->orderBy('display_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll(500);
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('services_active', 300, $loader)
            : $loader();
        $rows = is_array($rows) ? $rows : [];

        return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
    }

    public function findBySlugOrId(string $slugOrId): ?array
    {
        if (ctype_digit($slugOrId)) {
            return $this->find((int) $slugOrId);
        }

        return $this->where('slug', $slugOrId)->first();
    }
}
