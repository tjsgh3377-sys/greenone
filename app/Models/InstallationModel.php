<?php

namespace App\Models;

/**
 * installations — 설치사례 사진
 */
class InstallationModel extends ContentModel
{
    protected $table            = 'installations';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'category_id',
        'scene_id',
        'slug',
        'image',
        'thumb',
        'w',
        'h',
        'orientation',
        'alt_ko',
        'alt_en',
        'title_ko',
        'title_en',
        'desc_ko',
        'desc_en',
        'region',
        'project',
        'client',
        'model',
        'work_date',
        'related_group_ids',
        'source_catalog_page',
        'extra_data',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'category_id' => 'int',
        'scene_id' => '?int',
        'w' => 'int',
        'h' => 'int',
        'related_group_ids' => '?json-array',
        'extra_data' => '?json-array',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
