<?php

namespace App\Models;

use App\Libraries\SiteData;
use CodeIgniter\Model;

/**
 * 홈페이지에 표시되는 콘텐츠 테이블의 공통 모델.
 * 저장·수정·삭제 후 홈페이지 데이터 캐시를 비워, 관리자에서 고친 내용이 바로 반영되게 한다.
 */
abstract class ContentModel extends Model
{
    protected $afterInsert = ['clearSiteCache'];
    protected $afterUpdate = ['clearSiteCache'];
    protected $afterDelete = ['clearSiteCache'];

    protected function clearSiteCache(array $data): array
    {
        SiteData::clearCache();

        return $data;
    }

    /**
     * 정렬 순서대로 전체 목록 (관리자 목록·홈페이지 공용).
     */
    public function ordered(): static
    {
        return $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC');
    }
}
