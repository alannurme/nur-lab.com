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
        return $this->where('is_active', 1)
            ->orderBy('display_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }
}
