<?php

namespace App\Controllers\Admin;

use App\Models\SiteTextModel;

/**
 * 페이지 문구 (국문/영문) — 키 단위로 저장된 문구를 구역(section)별로 나눠 수정한다.
 * 새 키는 만들지 않고, 이미 있는 키의 값만 바꾼다. 값의 형태(문장 / 문장 목록 / 항목 목록)는 기존 값을 따른다.
 */
class SiteText extends AdminController
{
    public const LANGS = ['ko' => '국문', 'en' => '영문'];

    /** 구역 이름 (키의 첫 부분). '_base' 는 점이 없는 단일 키(siteName, brand, lang) */
    public const SECTIONS = [
        '_base'        => '기본',
        'nav'          => '메뉴',
        'common'       => '공통',
        'home'         => '메인',
        'overview'     => '기업소개',
        'greeting'     => '인사말',
        'philosophy'   => '경영이념',
        'certificates' => '인증현황',
        'location'     => '오시는 길',
        'productList'  => '제품 목록',
        'detail'       => '제품 상세',
        'spec'         => '사양 항목 이름',
        'applications' => '설치사례',
        'resources'    => '자료실',
        'contact'      => '문의하기',
        'footer'       => '푸터',
        'notFound'     => '404 페이지',
    ];

    public function index()
    {
        $lang = $this->lang((string) $this->request->getGet('lang'));
        $map  = (new SiteTextModel())->getMap($lang);
        $sections = $this->sectionsOf($map);
        $section  = (string) $this->request->getGet('section');
        if (! isset($sections[$section])) {
            $section = (string) array_key_first($sections);
        }

        return $this->render('site_text_form', [
            'title'    => '페이지 문구', 'active' => 'site-texts',
            'lang'     => $lang,
            'section'  => $section,
            'sections' => $sections,
            'texts'    => array_filter($map, fn ($k) => self::sectionOf($k) === $section, ARRAY_FILTER_USE_KEY),
            'other'    => (new SiteTextModel())->getMap($lang === 'ko' ? 'en' : 'ko'), // 다른 언어 문구 (번역 참고용)
        ]);
    }

    public function update()
    {
        $lang    = $this->lang((string) $this->request->getPost('lang'));
        $section = (string) $this->request->getPost('section');
        $input   = $this->request->getPost('t');
        $input   = is_array($input) ? $input : [];
        $model   = new SiteTextModel();
        $changed = 0;

        foreach ($model->getMap($lang) as $key => $current) {
            if (self::sectionOf($key) !== $section || ! array_key_exists($key, $input)) {
                continue; // 이 화면의 구역 · 이미 있는 키만
            }
            $value = self::convert($current, $input[$key]);
            if ($value === null || $value === $current) {
                continue;
            }
            $model->setText($lang, $key, $value);
            $changed++;
        }

        return redirect()->to(site_url('admin/site-texts') . '?' . http_build_query(['lang' => $lang, 'section' => $section]))
            ->with('success', $changed > 0 ? "문구 {$changed}개를 저장했습니다." : '바뀐 내용이 없습니다.');
    }

    private function lang(string $lang): string
    {
        return isset(self::LANGS[$lang]) ? $lang : 'ko';
    }

    public static function sectionOf(string $key): string
    {
        $p = strpos($key, '.');

        return $p === false ? '_base' : substr($key, 0, $p);
    }

    /** 이 언어에 있는 구역 목록 (정해진 순서 → 나머지) [section => 이름] */
    private function sectionsOf(array $map): array
    {
        $found = [];
        foreach (array_keys($map) as $key) {
            $found[self::sectionOf($key)] = true;
        }
        $out = [];
        foreach (self::SECTIONS as $s => $label) {
            if (isset($found[$s])) {
                $out[$s] = $label;
            }
        }
        foreach (array_keys($found) as $s) {
            $out[$s] ??= $s;
        }

        return $out;
    }

    /** 값 형태: 'text' 문장 · 'lines' 문장 목록 · 'items' 항목 목록 · '' 수정 불가 */
    public static function kind(mixed $value): string
    {
        if (! is_array($value)) {
            return is_scalar($value) || $value === null ? 'text' : '';
        }
        if (! array_is_list($value)) {
            return '';
        }
        if ($value === [] || ! is_array($value[0])) {
            return 'lines';
        }

        return 'items';
    }

    /** 항목 목록의 입력 칸 이름 (기존 항목들의 키, 첫 항목 순서 우선) */
    public static function itemFields(array $value): array
    {
        $fields = [];
        foreach ($value as $item) {
            foreach ((array) $item as $k => $v) {
                if (is_scalar($v) || $v === null) {
                    $fields[$k] = true;
                }
            }
        }

        return array_map('strval', array_keys($fields));
    }

    /** 입력값을 기존 값의 형태로 변환. 받을 수 없는 입력이면 null */
    private static function convert(mixed $current, mixed $in): mixed
    {
        switch (self::kind($current)) {
            case 'text':
                return is_string($in) ? mb_substr(str_replace("\r\n", "\n", trim($in)), 0, 5000) : null;

            case 'lines':
                return is_string($in) ? lines_to_array($in) : null;

            case 'items':
                if (! is_array($in)) {
                    return is_string($in) && trim($in) === '' ? [] : null;
                }
                $fields = self::itemFields($current);
                $out    = [];
                foreach ($in as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $item = [];
                    foreach ($fields as $f) { // 빈 칸은 저장하지 않는다 (홈페이지는 없는 값을 빈 값으로 처리)
                        $val = mb_substr(str_replace("\r\n", "\n", trim((string) ($row[$f] ?? ''))), 0, 2000);
                        if ($val !== '') {
                            $item[$f] = $val;
                        }
                    }
                    if ($item !== []) {
                        $out[] = $item;
                    }
                }

                return $out;
        }

        return null;
    }
}
