<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * subcategories — 제품 세부 분류
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateSubcategoriesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => false, 'default' => ''],
            'name_ko' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['category_id', 'slug']);
        $this->forge->addKey('category_id');
        $this->forge->createTable('subcategories', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('subcategories', true);
    }
}
