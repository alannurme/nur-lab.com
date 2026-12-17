<?php

namespace App\Models;

use CodeIgniter\Model;

class ToolModel extends Model
{
    protected $table      = 'tools';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function active(int $limit = 100): array
    {
        return $this->groupStart()
                ->where('is_active', 1)
                ->orWhere('status', 'active')
            ->groupEnd()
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
