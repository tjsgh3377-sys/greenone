<?php

namespace App\Models;

/**
 * seo_pages — 페이지별 검색 설정 (page_key 예: about, products/lt-curb)
 */
class SeoPageModel extends ContentModel
{
    protected $table            = 'seo_pages';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'page_key',
        'title_ko',
        'title_en',
        'desc_ko',
        'desc_en',
        'og_image',
        'noindex',
    ];
    protected array $casts      = [
        'id' => 'int',
        'noindex' => 'int',
    ];
}
