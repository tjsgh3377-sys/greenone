<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * product_groups — 제품군 (제품 상세페이지 단위)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateProductGroupsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'subcategory_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => false, 'default' => ''],
            'name_ko' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'description_ko' => ['type' => 'TEXT', 'null' => true],
            'description_en' => ['type' => 'TEXT', 'null' => true],
            'led_colors_catalog' => ['type' => 'TEXT', 'null' => true],
            'installation_case_ids' => ['type' => 'TEXT', 'null' => true],
            'issue_refs' => ['type' => 'TEXT', 'null' => true],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'pending_description' => ['type' => 'TEXT', 'null' => true],
            'source_catalog_page' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'extra_data' => ['type' => 'TEXT', 'null' => true],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'published' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('category_id');
        $this->forge->createTable('product_groups', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('product_groups', true);
    }
}
