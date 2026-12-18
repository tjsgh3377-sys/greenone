<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * site_texts — 페이지 문구 (국문/영문, 값은 JSON)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateSiteTextsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'lang' => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => false, 'default' => ''],
            'text_key' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false, 'default' => ''],
            'text_value' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['lang', 'text_key']);
        $this->forge->createTable('site_texts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('site_texts', true);
    }
}
