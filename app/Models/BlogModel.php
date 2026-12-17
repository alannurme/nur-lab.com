<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogModel extends Model
{
    protected $table      = 'blogs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function published(int $limit = 3): array
    {
        return $this->where('status', 'published')
            ->orderBy('created_at', 'DESC')
            ->findAll($limit);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }
}
