<?php

namespace App\Models;

class CategoryModel
{
    public static function serviceCategories(): array
    {
        $loader = static function (): array {
            return db_connect()->table('service_categories')
                ->where('is_active', 1)
                ->orderBy('display_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('service_categories', 600, $loader)
            : $loader();

        return is_array($rows) ? $rows : [];
    }

    public static function toolCategories(): array
    {
        $loader = static function (): array {
            return db_connect()->table('tool_categories')
                ->where('is_active', 1)
                ->orderBy('display_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        };

        $rows = function_exists('site_cache_remember')
            ? site_cache_remember('tool_categories', 600, $loader)
            : $loader();

        return is_array($rows) ? $rows : [];
    }
}
