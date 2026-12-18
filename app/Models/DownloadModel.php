<?php

namespace App\Models;

/**
 * downloads — 자료실 파일 (is_primary = 대표 카탈로그)
 */
class DownloadModel extends ContentModel
{
    protected $table            = 'downloads';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'slug',
        'title_ko',
        'title_en',
        'desc_ko',
        'desc_en',
        'file_path',
        'file_size',
        'file_date',
        'is_primary',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'file_size' => 'int',
        'is_primary' => 'int',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
