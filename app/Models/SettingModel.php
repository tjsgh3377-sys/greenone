<?php

namespace App\Models;

/**
 * settings — 회사 정보·사이트 설정 (키-값, 값은 JSON)
 */
class SettingModel extends ContentModel
{
    protected $table            = 'settings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'setting_key',
        'setting_value',
    ];
    protected array $casts      = [
        'id' => 'int',

    ];

    /**
     * 설정 값 읽기 (값은 JSON 으로 저장).
     */
    public function getValue(string $key, mixed $default = null): mixed
    {
        $row = $this->where('setting_key', $key)->first();

        return $row ? json_decode((string) $row['setting_value'], true) : $default;
    }

    /**
     * 설정 값 저장 (없으면 추가, 있으면 수정).
     */
    public function setValue(string $key, mixed $value): bool
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE);
        $row  = $this->where('setting_key', $key)->first();

        return $row
            ? $this->update($row['id'], ['setting_value' => $json])
            : (bool) $this->insert(['setting_key' => $key, 'setting_value' => $json]);
    }
}
