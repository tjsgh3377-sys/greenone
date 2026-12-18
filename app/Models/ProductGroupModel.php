<?php

namespace App\Models;

/**
 * product_groups — 제품군 (제품 상세페이지 단위)
 */
class ProductGroupModel extends ContentModel
{
    protected $table            = 'product_groups';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'category_id',
        'subcategory_id',
        'slug',
        'name_ko',
        'name_en',
        'description_ko',
        'description_en',
        'led_colors_catalog',
        'installation_case_ids',
        'issue_refs',
        'verification_status',
        'pending_description',
        'source_catalog_page',
        'extra_data',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'category_id' => 'int',
        'subcategory_id' => '?int',
        'description_ko' => '?json-array',
        'description_en' => '?json-array',
        'led_colors_catalog' => '?json-array',
        'installation_case_ids' => '?json-array',
        'issue_refs' => '?json-array',
        'pending_description' => '?json-array',
        'extra_data' => '?json-array',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
