<?php

namespace App\Models;

/**
 * site_texts — 페이지 문구 (국문/영문, 값은 JSON)
 */
class SiteTextModel extends ContentModel
{
    protected $table            = 'site_texts';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'lang',
        'text_key',
        'text_value',
    ];
    protected array $casts      = [
        'id' => 'int',

    ];

    /**
     * 한 언어의 문구 전체를 [키 => 값] 으로 (값은 JSON 디코딩).
     */
    public function getMap(string $lang): array
    {
        $map = [];

        foreach ($this->where('lang', $lang)->orderBy('id', 'ASC')->findAll() as $row) {
            $map[$row['text_key']] = json_decode((string) $row['text_value'], true);
        }

        return $map;
    }

    /**
     * 문구 하나 저장 (없으면 추가).
     */
    public function setText(string $lang, string $key, mixed $value): bool
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE);
        $row  = $this->where(['lang' => $lang, 'text_key' => $key])->first();

        return $row
            ? $this->update($row['id'], ['text_value' => $json])
            : (bool) $this->insert(['lang' => $lang, 'text_key' => $key, 'text_value' => $json]);
    }
}
