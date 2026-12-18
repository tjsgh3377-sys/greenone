<?php

namespace App\Models;

/**
 * products — 제품 모델 (제품군 하위)
 */
class ProductModel extends ContentModel
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'group_id',
        'slug',
        'model',
        'name_ko',
        'name_en',
        'power_type',
        'led_colors',
        'procurement_id',
        'price',
        'price_basis',
        'price_note',
        'specifications',
        'model_source',
        'power_type_catalog',
        'verification_status',
        'issue_refs',
        'source_catalog_page',
        'extra_data',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'group_id' => 'int',
        'led_colors' => '?json-array',
        'price' => '?int',
        'specifications' => '?json-array',
        'model_source' => '?json-array',
        'power_type_catalog' => '?json-array',
        'issue_refs' => '?json-array',
        'extra_data' => '?json-array',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
