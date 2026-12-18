<?php

namespace App\Models;

/**
 * installation_scenes — 설치사례 유형 (횡단보도, 교량 …)
 */
class InstallationSceneModel extends ContentModel
{
    protected $table            = 'installation_scenes';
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
        'source_catalog_pages',
        'related_group_ids',
        'sort_order',
    ];
    protected array $casts      = [
        'id' => 'int',
        'category_id' => 'int',
        'source_catalog_pages' => '?json-array',
        'related_group_ids' => '?json-array',
        'sort_order' => 'int',
    ];
}
