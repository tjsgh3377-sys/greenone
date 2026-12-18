<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * navigation_items — 메뉴 (PC·모바일·푸터 공용, parent_id = 0 이 상위 메뉴)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateNavigationItemsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'parent_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'item_key' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => false, 'default' => ''],
            'href' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'label_ko' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'label_en' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'category_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'visible' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('item_key');
        $this->forge->addKey('parent_id');
        $this->forge->createTable('navigation_items', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('navigation_items', true);
    }
}
