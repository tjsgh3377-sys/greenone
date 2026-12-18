<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * settings — 회사 정보·사이트 설정 (키-값, 값은 JSON)
 * MySQL 5.6 호환: utf8mb4 인덱스 길이 제한(767바이트) 때문에 인덱스 컬럼은 VARCHAR(191) 이하, JSON 값은 TEXT 에 저장.
 */
class CreateSettingsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('settings', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('settings', true);
    }
}
