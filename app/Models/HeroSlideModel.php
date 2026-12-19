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
        $loader = function (): array {
            return $this->groupStart()
                    ->where('status', 'active')
                    ->orWhere('status', null)
                ->groupEnd()
                ->orderBy('display_order', 'ASC')
                ->orderBy('order_index', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('hero_slides', 300, $loader)
            : $loader();

        return is_array($rows) ? $rows : [];
    }
}
