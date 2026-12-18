<?php

namespace App\Models;

/**
 * inquiries — 홈페이지 문의 접수
 */
class InquiryModel extends \CodeIgniter\Model
{
    protected $table            = 'inquiries';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'lang',
        'inquiry_type',
        'name',
        'company',
        'phone',
        'email',
        'product',
        'message',
        'status',
        'memo',
        'ip_address',
        'user_agent',
    ];
    protected array $casts      = [
        'id' => 'int',

    ];
}
