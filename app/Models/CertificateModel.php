<?php

namespace App\Models;

/**
 * certificates — 인증서·지식재산권 (kind: cert / ip)
 */
class CertificateModel extends ContentModel
{
    protected $table            = 'certificates';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'kind',
        'doc_type',
        'slug',
        'name_ko',
        'name_en',
        'image',
        'w',
        'h',
        'image_version',
        'issuer',
        'issue_date',
        'valid_until',
        'holder',
        'app_no',
        'reg_no',
        'app_date',
        'reg_date',
        'owner',
        'desc_ko',
        'desc_en',
        'sort_order',
        'published',
    ];
    protected array $casts      = [
        'id' => 'int',
        'w' => 'int',
        'h' => 'int',
        'image_version' => 'int',
        'sort_order' => 'int',
        'published' => 'int',
    ];
}
