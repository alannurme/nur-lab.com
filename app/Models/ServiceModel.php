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
        return $this->where('status', 'active')
            ->orderBy('display_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }

    public function findBySlugOrId(string $slugOrId): ?array
    {
        if (ctype_digit($slugOrId)) {
            return $this->find((int) $slugOrId);
        }

        return $this->where('slug', $slugOrId)->first();
    }
}
