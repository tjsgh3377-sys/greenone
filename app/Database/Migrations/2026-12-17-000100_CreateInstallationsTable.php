<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * installations — 설치사례 사진
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateInstallationsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'scene_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => false, 'default' => ''],
            'image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'thumb' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'w' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'h' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'orientation' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'alt_ko' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'alt_en' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'title_ko' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'title_en' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'desc_ko' => ['type' => 'TEXT', 'null' => true],
            'desc_en' => ['type' => 'TEXT', 'null' => true],
            'region' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'project' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => ''],
            'client' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'model' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'work_date' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => ''],
            'related_group_ids' => ['type' => 'TEXT', 'null' => true],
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
        $this->forge->addKey('scene_id');
        $this->forge->createTable('installations', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('installations', true);
    }
}
