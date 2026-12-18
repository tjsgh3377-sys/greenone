<?php

namespace App\Models;

/**
 * categories — 제품 카테고리 (도로표지병, LED 경관조명 …)
 */
class CategoryModel extends ContentModel
{
    protected $table            = 'categories';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'slug',
        'name_ko',
        'name_en',
        'eyebrow',
        'lead_ko',
        'lead_en',
        'seo_title_ko',
        'seo_title_en',
        'seo_desc_ko',
        'seo_desc_en',
        'card_label',
        'show_power_filter',
        'grid_columns',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'show_power_filter' => 'int',
        'grid_columns' => 'int',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
