<?php

namespace App\Models;

/**
 * admin_users — 관리자 계정
 */
class AdminUserModel extends \CodeIgniter\Model
{
    protected $table            = 'admin_users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'username',
        'password_hash',
        'name',
        'last_login_at',
    ];
    protected array $casts      = [
        'id' => 'int',

    ];
}
