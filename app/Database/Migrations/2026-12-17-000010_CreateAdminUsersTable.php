<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * admin_users — 관리자 계정
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateAdminUsersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'username' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'name' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('username');
        $this->forge->createTable('admin_users', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('admin_users', true);
    }
}
