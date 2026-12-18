<?php

namespace App\Controllers\Admin;

use App\Models\SeoPageModel;
use RuntimeException;

/**
 * 페이지별 검색(SEO) 설정 — 검색 결과 제목·설명, SNS 공유 이미지, 검색 제외.
 * page_key 는 홈페이지 주소에서 /ko/ 뒤 부분 (홈은 빈 문자열).
 */
class SeoPage extends AdminController
{
    public function index()
    {
        return $this->render('seo_page_list', [
            'title' => '검색(SEO) 설정', 'active' => 'seo-pages',
            'rows'  => (new SeoPageModel())->orderBy('page_key', 'ASC')->findAll(),
        ]);
    }

    public function create()
    {
        return $this->render('seo_page_form', ['title' => '검색 설정 추가', 'active' => 'seo-pages', 'row' => null]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new SeoPageModel())->find($id) ?? $this->notFound();

        return $this->render('seo_page_form', ['title' => '검색 설정 수정', 'active' => 'seo-pages', 'row' => $row]);
    }

    public function update(int $id)
    {
        $row = (new SeoPageModel())->find($id) ?? $this->notFound();

        return $this->save($row);
    }

    public function delete(int $id)
    {
        (new SeoPageModel())->find($id) ?? $this->notFound();
        (new SeoPageModel())->delete($id);

        return $this->done('seo-pages', '삭제했습니다.');
    }

    /**
     * 입력한 페이지 주소 → page_key. 예) "/ko/about.html" → "about", "index" → "" (홈)
     */
    public static function normalizeKey(string $key): string
    {
        $key = strtolower(trim($key));
        $key = (string) preg_replace('#^https?://[^/]+#', '', $key);
        $key = (string) preg_replace('#[?\#].*$#', '', $key);
        $key = trim($key, '/');
        $key = (string) preg_replace('#^(ko|en)(/|$)#', '', $key);
        $key = (string) preg_replace('#\.html$#', '', $key);
        $key = (string) preg_replace('#(^|/)index$#', '', $key);
        $key = (string) preg_replace('#[^a-z0-9/_-]#', '', $key);

        return trim((string) preg_replace('#/+#', '/', $key), '/');
    }

    private function save(?array $old)
    {
        $id       = $old['id'] ?? null;
        $page_key = mb_substr(self::normalizeKey($this->str('page_key')), 0, 150);
        if ($this->isTaken(new SeoPageModel(), 'page_key', $page_key, $id)) {
            return $this->failBack('이미 설정이 있는 페이지입니다(삭제한 항목 포함): ' . ($page_key === '' ? '홈' : $page_key));
        }
        $row = [
            'page_key' => $page_key,
            'title_ko' => $this->str('title_ko', 255),
            'title_en' => $this->str('title_en', 255),
            'desc_ko'  => $this->str('desc_ko'),
            'desc_en'  => $this->str('desc_en'),
            'noindex'  => $this->flag('noindex'),
        ];
        $remove_old = false;
        if ($this->hasFile('og_image')) {
            try {
                $up = $this->uploader()->image($this->request->getFile('og_image'), 'banners', 'og-' . ($page_key !== '' ? str_replace('/', '-', $page_key) : 'home'), [['max' => 1200, 'q' => 85]])[0];
            } catch (RuntimeException $e) {
                return $this->failBack($e->getMessage());
            }
            $row['og_image'] = $up['src'];
            $remove_old      = true;
        } elseif ($this->flag('og_image_remove')) {
            $row['og_image'] = '';
            $remove_old      = true;
        }

        $model = new SeoPageModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
            if ($remove_old) {
                $this->uploader()->remove($old['og_image']);
            }
        }

        return $this->done('seo-pages/edit/' . $id);
    }
}
