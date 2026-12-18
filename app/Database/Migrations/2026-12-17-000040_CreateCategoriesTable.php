<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * categories — 제품 카테고리 (도로표지병, LED 경관조명 …)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateCategoriesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => false, 'default' => ''],
            'name_ko' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'eyebrow' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'lead_ko' => ['type' => 'TEXT', 'null' => true],
            'lead_en' => ['type' => 'TEXT', 'null' => true],
            'seo_title_ko' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'seo_title_en' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'seo_desc_ko' => ['type' => 'TEXT', 'null' => true],
            'seo_desc_en' => ['type' => 'TEXT', 'null' => true],
            'card_label' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'show_power_filter' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 0],
            'grid_columns' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'published' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('categories', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('categories', true);
    }
}
