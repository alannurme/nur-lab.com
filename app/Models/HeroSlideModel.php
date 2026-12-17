<?php

namespace App\Models;

use CodeIgniter\Model;

class HeroSlideModel extends Model
{
    protected $table      = 'hero_slides';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function active(): array
    {
        return $this->groupStart()
                ->where('status', 'active')
                ->orWhere('status', null)
            ->groupEnd()
            ->orderBy('display_order', 'ASC')
            ->orderBy('order_index', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
