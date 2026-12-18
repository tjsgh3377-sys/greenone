<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * product_images — 제품 모델 이미지
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateProductImagesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'product_id' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'src' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'w' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'h' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'alt_ko' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'alt_en' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => ''],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('product_id');
        $this->forge->createTable('product_images', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('product_images', true);
    }
}
