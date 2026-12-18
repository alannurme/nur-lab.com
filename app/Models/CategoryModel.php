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
