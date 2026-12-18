<?php

namespace App\Controllers\Admin;

use App\Models\SettingModel;
use RuntimeException;

/**
 * 회사 정보 · 메인 설정 (settings 테이블의 company.* / site.* 키)
 */
class Setting extends AdminController
{
    /** 회사 정보 입력 칸 [키 => [이름, 최대 길이, 여러 줄]] */
    public const COMPANY = [
        'nameKo'         => ['회사명 (국문)', 100, false],
        'nameEn'         => ['회사명 (영문)', 100, false],
        'ceoKo'          => ['대표자 (국문)', 50, false],
        'ceoEn'          => ['대표자 (영문)', 50, false],
        'businessNo'     => ['사업자등록번호', 30, false],
        'postalCode'     => ['우편번호', 10, false],
        'addressKo'      => ['주소 (국문)', 200, false],
        'addressEn'      => ['주소 (영문)', 300, false],
        'tel'            => ['전화', 30, false],
        'telIntl'        => ['전화 (국제 표기)', 30, false],
        'fax'            => ['팩스', 30, false],
        'faxIntl'        => ['팩스 (국제 표기)', 30, false],
        'email'          => ['이메일', 100, false],
        'businessKo'     => ['업종 (국문)', 200, false],
        'businessEn'     => ['업종 (영문)', 200, false],
        'registrationKo' => ['등록 구분 (국문)', 200, false],
        'registrationEn' => ['등록 구분 (영문)', 200, false],
        'sloganKo'       => ['슬로건 (국문)', 300, true],
        'sloganEn'       => ['슬로건 (영문)', 300, true],
        'subSloganKo'    => ['보조 슬로건 (국문)', 300, true],
        'subSloganEn'    => ['보조 슬로건 (영문)', 300, true],
    ];

    /** 메인 화면 구역 */
    public const HOME_SECTIONS = [
        'products'   => '제품 소개',
        'tech'       => '기술 특장점',
        'collection' => '대표 제품',
        'gallery'    => '설치사례 갤러리',
        'about'      => '회사 소개',
        'certs'      => '인증 현황',
        'contact'    => '문의 안내',
    ];

    /** 메인 · 회사소개 이미지 */
    public const HOME_IMAGES = [
        'roadStud' => '메인 — 도로표지병 소개 이미지',
        'lighting' => '메인 — LED 경관조명 소개 이미지',
        'about'    => '메인 — 회사 소개 이미지',
        'overview' => '기업소개 페이지 상단 이미지',
    ];

    public function index()
    {
        $model    = new SettingModel();
        $company  = [];
        $extra    = [];
        foreach ($model->like('setting_key', 'company.', 'after')->orderBy('id', 'ASC')->findAll() as $row) {
            $key = substr($row['setting_key'], 8);
            $company[$key] = json_decode((string) $row['setting_value'], true);
            if (! isset(self::COMPANY[$key]) && $key !== 'catalogFile') {
                $extra[] = $key;
            }
        }

        return $this->render('setting_form', [
            'title'       => '회사 정보 · 메인 설정', 'active' => 'settings',
            'company'     => $company,
            'extra_keys'  => $extra,
            'show_notes'  => (bool) $model->getValue('site.showVerificationNotes', true),
            'sections'    => (array) $model->getValue('site.homeSections', []),
            'hero'        => (array) $model->getValue('site.heroImage', []),
            'home_images' => (array) $model->getValue('site.homeImages', []),
        ]);
    }

    public function update()
    {
        $model = new SettingModel();
        $email = $this->str('company_email', 100);
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->failBack('이메일 형식이 올바르지 않습니다.');
        }

        // 이미지 (실패하면 아무것도 저장하지 않는다)
        $uploads = [];
        try {
            if ($this->hasFile('hero_image')) {
                $uploads['hero'] = $this->uploader()->image($this->request->getFile('hero_image'), 'banners', 'hero', [['max' => 2000, 'q' => 82], ['max' => 900, 'q' => 82, 'sub' => 'w900/']]); // 같은 파일명이라 모바일용은 하위 폴더에
            }
            foreach (array_keys(self::HOME_IMAGES) as $key) {
                if ($this->hasFile('home_image_' . $key)) {
                    $uploads[$key] = $this->uploader()->image($this->request->getFile('home_image_' . $key), 'company', 'home-' . $key, [['max' => 1600, 'q' => 84]])[0];
                }
            }
        } catch (RuntimeException $e) {
            foreach ($uploads as $k => $up) { // 이번에 올린 파일 정리
                foreach ($k === 'hero' ? $up : [$up] as $one) {
                    $this->uploader()->remove($one['src']);
                }
            }

            return $this->failBack($e->getMessage());
        }

        // 회사 정보 (값이 바뀐 것만 저장)
        $current = [];
        foreach ($model->like('setting_key', 'company.', 'after')->findAll() as $row) {
            $current[substr($row['setting_key'], 8)] = json_decode((string) $row['setting_value'], true);
        }
        foreach (self::COMPANY as $key => [, $max, $multi]) {
            $value = $this->str('company_' . $key, $max);
            if (! $multi) {
                $value = str_replace(["\r", "\n"], ' ', $value);
            }
            if (($current[$key] ?? null) !== $value) {
                $model->setValue('company.' . $key, $value);
            }
        }

        $model->setValue('site.showVerificationNotes', (bool) $this->flag('show_verification_notes'));
        $picked   = $this->strList('home_sections');
        $sections = [];
        foreach (array_keys(self::HOME_SECTIONS) as $key) {
            $sections[$key] = in_array($key, $picked, true);
        }
        $model->setValue('site.homeSections', $sections);

        if (isset($uploads['hero'])) {
            $old = (array) $model->getValue('site.heroImage', []);
            [$big, $small] = $uploads['hero'];
            $model->setValue('site.heroImage', ['src' => $big['src'], 'src900' => $small['src'], 'w' => $big['w'], 'h' => $big['h']]);
            $this->uploader()->remove($old['src'] ?? null);
            $this->uploader()->remove($old['src900'] ?? null);
        }
        $images  = (array) $model->getValue('site.homeImages', []);
        $changed = false;
        foreach (array_keys(self::HOME_IMAGES) as $key) {
            if (! isset($uploads[$key])) {
                continue;
            }
            $this->uploader()->remove($images[$key]['src'] ?? null);
            $images[$key] = ['src' => $uploads[$key]['src'], 'w' => $uploads[$key]['w'], 'h' => $uploads[$key]['h']];
            $changed      = true;
        }
        if ($changed) {
            $model->setValue('site.homeImages', $images);
        }

        return $this->done('settings');
    }
}
