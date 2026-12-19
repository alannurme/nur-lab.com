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
        $loader = function (): array {
            return $this->db->table('tools t')
                ->select('t.*, tc.name AS category')
                ->join('tool_categories tc', 'tc.id = t.category_id', 'left')
                ->groupStart()
                    ->where('t.is_active', 1)
                    ->orWhere('t.status', 'active')
                ->groupEnd()
                ->orderBy('t.display_order', 'ASC')
                ->orderBy('t.id', 'ASC')
                ->limit(500)
                ->get()
                ->getResultArray();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('tools_active', 300, $loader)
            : $loader();
        $rows = is_array($rows) ? $rows : [];

        return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
    }

    public function findBySlugOrId(string $slugOrId): ?array
    {
        $builder = $this->db->table('tools t')
            ->select('t.*, tc.name AS category')
            ->join('tool_categories tc', 'tc.id = t.category_id', 'left');

        if (ctype_digit($slugOrId)) {
            $row = $builder->where('t.id', (int) $slugOrId)->get()->getRowArray();
        } else {
            $row = $builder->where('t.slug', $slugOrId)->get()->getRowArray();
        }

        return $row ?: null;
    }
}