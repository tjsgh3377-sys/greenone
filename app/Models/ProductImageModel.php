<?php

namespace App\Models;

/**
 * product_images — 제품 모델 이미지
 */
class ProductImageModel extends ContentModel
{
    protected $table            = 'product_images';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'product_id',
        'src',
        'w',
        'h',
        'alt_ko',
        'alt_en',
        'sort_order',
    ];
    protected array $casts      = [
        'id' => 'int',
        'product_id' => 'int',
        'w' => 'int',
        'h' => 'int',
        'sort_order' => 'int',
    ];
}
