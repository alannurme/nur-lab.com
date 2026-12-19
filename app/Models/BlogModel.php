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
        $loader = function (): array {
            return $this->groupStart()
                    ->where('status', 'published')
                    ->orWhere('status', 'Published')
                ->groupEnd()
                ->orderBy('created_at', 'DESC')
                ->findAll(200);
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('blogs_published', 300, $loader)
            : $loader();
        $rows = is_array($rows) ? $rows : [];

        return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
    }

    public function allWithCategory(): array
    {
        $loader = function (): array {
            return $this->db->table('blogs b')
                ->select('b.*, c.name as category_name')
                ->join('blog_categories c', 'b.category_id = c.id', 'left')
                ->orderBy('b.created_at', 'DESC')
                ->get()
                ->getResultArray();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('blogs_all_with_category', 300, $loader)
            : $loader();

        return is_array($rows) ? $rows : [];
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
        $loader = function (): array {
            return $this->db->table('blog_categories')
                ->orderBy('display_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('blog_categories', 600, $loader)
            : $loader();

        return is_array($rows) ? $rows : [];
    }
}