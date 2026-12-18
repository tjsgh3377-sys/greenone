<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * inquiries — 홈페이지 문의 접수
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateInquiriesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'lang' => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => false, 'default' => ''],
            'inquiry_type' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'name' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'company' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'email' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'product' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'message' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'memo' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => false, 'default' => ''],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('status');
        $this->forge->createTable('inquiries', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('inquiries', true);
    }
}
