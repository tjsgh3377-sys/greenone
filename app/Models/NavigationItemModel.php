<?php

namespace App\Models;

/**
 * navigation_items — 메뉴 (PC·모바일·푸터 공용, parent_id = 0 이 상위 메뉴)
 */
class NavigationItemModel extends ContentModel
{
    protected $table            = 'navigation_items';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'parent_id',
        'item_key',
        'href',
        'label_ko',
        'label_en',
        'category_id',
        'visible',
        'sort_order',
    ];
    protected array $casts      = [
        'id' => 'int',
        'parent_id' => 'int',
        'category_id' => '?int',
        'visible' => 'int',
        'sort_order' => 'int',
    ];
}
