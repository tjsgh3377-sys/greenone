<?php

namespace App\Models;

/**
 * subcategories — 제품 세부 분류
 */
class SubcategoryModel extends ContentModel
{
    protected $table            = 'subcategories';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'category_id',
        'slug',
        'name_ko',
        'name_en',
        'sort_order',
    ];
    protected array $casts      = [
        'id' => 'int',
        'category_id' => 'int',
        'sort_order' => 'int',
    ];
}
