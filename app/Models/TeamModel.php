<?php

namespace App\Models;

use CodeIgniter\Model;

class TeamModel extends Model
{
    protected $table      = 'team_members';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function active(int $limit = 4): array
    {
        $loader = function (): array {
            return $this->where('is_active', 1)
                ->orderBy('display_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll(200);
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('team_active', 300, $loader)
            : $loader();
        $rows = is_array($rows) ? $rows : [];

        return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
    }
}
