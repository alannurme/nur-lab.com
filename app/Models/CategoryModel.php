<?php

namespace App\Models;

class CategoryModel
{
    public static function serviceCategories(): array
    {
        $rows = db_connect()->table('service_categories')
            ->where('is_active', 1)
            ->orderBy('display_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return [
                ['name' => 'Digital Strategy', 'icon' => 'fas fa-search'],
                ['name' => 'Development', 'icon' => 'fas fa-code'],
                ['name' => 'Creative', 'icon' => 'fas fa-paint-brush'],
            ];
        }

        return $rows;
    }

    public static function toolCategories(): array
    {
        return db_connect()->table('tool_categories')
            ->where('is_active', 1)
            ->orderBy('display_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
