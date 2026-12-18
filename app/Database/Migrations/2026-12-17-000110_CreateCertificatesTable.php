<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * certificates — 인증서·지식재산권 (kind: cert / ip)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateCertificatesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kind' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => false, 'default' => ''],
            'doc_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => false, 'default' => ''],
            'name_ko' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'w' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'h' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'image_version' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'issuer' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'issue_date' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'valid_until' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'holder' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'app_no' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'reg_no' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'app_date' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'reg_date' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'owner' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'desc_ko' => ['type' => 'TEXT', 'null' => true],
            'desc_en' => ['type' => 'TEXT', 'null' => true],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'published' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('kind');
        $this->forge->createTable('certificates', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('certificates', true);
    }
}
