<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * products — 제품 모델 (제품군 하위)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateProductsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'group_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => false, 'default' => ''],
            'model' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'name_ko' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'power_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'led_colors' => ['type' => 'TEXT', 'null' => true],
            'procurement_id' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false, 'default' => ''],
            'price' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'price_basis' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'price_note' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'specifications' => ['type' => 'TEXT', 'null' => true],
            'model_source' => ['type' => 'TEXT', 'null' => true],
            'power_type_catalog' => ['type' => 'TEXT', 'null' => true],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'issue_refs' => ['type' => 'TEXT', 'null' => true],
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
        $this->forge->addKey('group_id');
        $this->forge->createTable('products', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('products', true);
    }
}
