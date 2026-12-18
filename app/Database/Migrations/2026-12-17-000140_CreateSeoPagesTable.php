<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * seo_pages — 페이지별 검색 설정 (page_key 예: about, products/lt-curb)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateSeoPagesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'page_key' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false, 'default' => ''],
            'title_ko' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'title_en' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'desc_ko' => ['type' => 'TEXT', 'null' => true],
            'desc_en' => ['type' => 'TEXT', 'null' => true],
            'og_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'noindex' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('page_key');
        $this->forge->createTable('seo_pages', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('seo_pages', true);
    }
}
