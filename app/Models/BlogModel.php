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
        return $this->groupStart()
                ->where('status', 'published')
                ->orWhere('status', 'Published')
            ->groupEnd()
            ->orderBy('created_at', 'DESC')
            ->findAll($limit);
    }

    public function allWithCategory(): array
    {
        return $this->db->table('blogs b')
            ->select('b.*, c.name as category_name')
            ->join('blog_categories c', 'b.category_id = c.id', 'left')
            ->orderBy('b.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }

    public function findBySlugWithCategory(string $slug): ?array
    {
        return $this->db->table('blogs b')
            ->select('b.*, c.name as category_name')
            ->join('blog_categories c', 'b.category_id = c.id', 'left')
            ->where('b.slug', $slug)
            ->get()
            ->getRowArray();
    }

    public function categories(): array
    {
        return $this->db->table('blog_categories')
            ->orderBy('display_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }
}