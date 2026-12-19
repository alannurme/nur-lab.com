<?php

namespace App\Models;

use CodeIgniter\Model;

class TestimonialModel extends Model
{
    protected $table      = 'testimonials';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function active(int $limit = 6): array
    {
        $loader = function (): array {
            return $this->where('is_active', 1)
                ->orderBy('display_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll(200);
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('testimonials_active', 300, $loader)
            : $loader();
        $rows = is_array($rows) ? $rows : [];

        return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
    }
}
