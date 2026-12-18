<?php

namespace App\Libraries;

use App\Models\CategoryModel;
use App\Models\CertificateModel;
use App\Models\DownloadModel;
use App\Models\InstallationModel;
use App\Models\InstallationSceneModel;
use App\Models\NavigationItemModel;
use App\Models\ProductGroupModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\SeoPageModel;
use App\Models\SettingModel;
use App\Models\SiteTextModel;
use App\Models\SubcategoryModel;

/**
 * 홈페이지 표시용 데이터 조립.
 *
 * DB 의 여러 테이블을 읽어 화면에서 쓰기 쉬운 하나의 배열로 만든다(기존 정적 사이트의 data/*.json 과 같은 모양).
 * - 비공개(published = 0) 항목, 빈 모델/이미지는 제외하고 기본값을 채운다.
 * - 결과는 캐시에 저장하며, 관리자에서 저장하면 ContentModel 이 캐시를 비운다.
 * - 관리자 미리보기($includeHidden = true)일 때는 비공개 항목도 포함하고 캐시를 쓰지 않는다.
 */
class SiteData
{
    public const CACHE_KEY = 'site_data';
    public const PLACEHOLDER = ['src' => 'images/brand/symbol.png', 'w' => 767, 'h' => 536];
    public const POWER_ORDER = ['battery', 'hybrid', 'solar', 'electric', 'unconfirmed'];

    public static function clearCache(): void
    {
        cache()->delete(self::CACHE_KEY);
    }

    public static function load(bool $includeHidden = false): array
    {
        if ($includeHidden) {
            return (new self())->build(true);
        }
        $data = cache(self::CACHE_KEY);
        if (! is_array($data)) {
            $data = (new self())->build(false);
            cache()->save(self::CACHE_KEY, $data, 86400);
        }

        return $data;
    }

    private bool $all = false;

    private function on(array $row): bool
    {
        return $this->all || ! empty($row['published']);
    }

    public function build(bool $includeHidden): array
    {
        $this->all = $includeHidden;

        // ── 설정 (company.* / site.* / products.*) ──
        $settings = [];
        foreach ((new SettingModel())->findAll() as $row) {
            [$group, $key] = array_pad(explode('.', $row['setting_key'], 2), 2, '');
            $settings[$group][$key] = json_decode((string) $row['setting_value'], true);
        }
        $co         = $settings['company'] ?? [];
        $co['site'] = $settings['site'] ?? [];
        $powerTypes = $settings['products']['powerTypes'] ?? [];
        $ledNames   = $settings['products']['ledColorNames'] ?? [];

        // ── 문구 ──
        $textModel = new SiteTextModel();
        $txt       = ['ko' => self::unflatten($textModel->getMap('ko')), 'en' => self::unflatten($textModel->getMap('en'))];

        // ── 카테고리 ──
        $catRows = array_filter((new CategoryModel())->ordered()->findAll(), fn ($c) => $this->on($c));
        $catById = [];
        $categories = [];
        foreach ($catRows as $c) {
            $catById[$c['id']] = $c['slug'];
            $categories[] = [
                'id' => $c['slug'], 'dbId' => $c['id'], 'nameKo' => $c['name_ko'], 'nameEn' => $c['name_en'] ?: $c['name_ko'], 'page' => $c['slug'] . '.html',
                'eyebrow' => $c['eyebrow'], 'leadKo' => $c['lead_ko'], 'leadEn' => $c['lead_en'], 'seoTitleKo' => $c['seo_title_ko'], 'seoTitleEn' => $c['seo_title_en'],
                'seoDescKo' => $c['seo_desc_ko'], 'seoDescEn' => $c['seo_desc_en'], 'cardLabel' => $c['card_label'] ?: 'category',
                'showPowerFilter' => (bool) $c['show_power_filter'], 'columns' => (int) $c['grid_columns'], 'published' => (bool) $c['published'],
            ];
        }
        $subById = [];
        $subcategories = [];
        foreach ((new SubcategoryModel())->ordered()->findAll() as $s) {
            if (! isset($catById[$s['category_id']])) {
                continue;
            }
            $subById[$s['id']] = $s['slug'];
            $subcategories[] = ['id' => $s['slug'], 'category' => $catById[$s['category_id']], 'nameKo' => $s['name_ko'], 'nameEn' => $s['name_en'] ?: $s['name_ko']];
        }

        // ── 제품군 · 모델 · 이미지 ──
        $images = [];
        foreach ((new ProductImageModel())->ordered()->findAll() as $im) {
            if ($im['src'] !== '') {
                $images[$im['product_id']][] = ['src' => $im['src'], 'w' => $im['w'] ?: null, 'h' => $im['h'] ?: null, 'altKo' => $im['alt_ko'], 'altEn' => $im['alt_en']];
            }
        }
        $modelsByGroup = [];
        foreach ((new ProductModel())->ordered()->findAll() as $m) {
            if (! $this->on($m) || trim((string) $m['model']) === '') {
                continue;
            }
            $specs = [];
            foreach ($m['specifications'] ?? [] as $s) {
                if (! empty($s['hidden']) || (($s['ko'] ?? '') === '' && ($s['en'] ?? '') === '')) {
                    continue;
                }
                $s['ko']  = ($s['ko'] ?? '') !== '' ? $s['ko'] : ($s['en'] ?? '');
                $s['en']  = ($s['en'] ?? '') !== '' ? $s['en'] : $s['ko'];
                $s['key'] = $s['key'] ?? '';
                $specs[]  = $s;
            }
            $modelsByGroup[$m['group_id']][] = [
                'id' => $m['slug'], 'dbId' => $m['id'], 'model' => $m['model'], 'nameKo' => $m['name_ko'], 'nameEn' => $m['name_en'],
                'powerType' => isset($powerTypes[$m['power_type']]) ? $m['power_type'] : 'unconfirmed',
                'ledColors' => array_values(array_filter($m['led_colors'] ?? [], fn ($c) => isset($ledNames[$c]))),
                'procurementId' => (string) $m['procurement_id'], 'images' => $images[$m['id']] ?? [self::PLACEHOLDER], 'specifications' => $specs,
                'verificationStatus' => $m['verification_status'] ?: 'verified', 'issueRefs' => $m['issue_refs'] ?? [],
                'modelSource' => $m['model_source'] ?: ['specTable' => $m['model'], 'imageCaption' => $m['model']],
                'powerTypeCatalog' => $m['power_type_catalog'] ?: null,
            ];
        }
        $groups = [];
        foreach ((new ProductGroupModel())->ordered()->findAll() as $g) {
            if (! $this->on($g) || ! isset($catById[$g['category_id']]) || empty($modelsByGroup[$g['id']])) {
                continue;
            }
            $models = $modelsByGroup[$g['id']];
            $nameEn = $g['name_en'] ?: $g['name_ko'];
            foreach ($models as &$m) {
                $m['nameKo'] = $m['nameKo'] ?: $g['name_ko'];
                $m['nameEn'] = $m['nameEn'] ?: $nameEn;
            }
            unset($m);
            $pts = array_values(array_unique(array_column($models, 'powerType')));
            usort($pts, fn ($a, $b) => array_search($a, self::POWER_ORDER, true) <=> array_search($b, self::POWER_ORDER, true));
            $clean = fn ($v) => array_values(array_filter((array) ($v ?? []), fn ($x) => $x !== '' && $x !== null));
            $groups[] = [
                'id' => $g['slug'], 'dbId' => $g['id'], 'category' => $catById[$g['category_id']], 'subcategory' => $subById[$g['subcategory_id'] ?? 0] ?? '',
                'nameKo' => $g['name_ko'], 'nameEn' => $nameEn, 'descriptionKo' => $clean($g['description_ko']), 'descriptionEn' => $clean($g['description_en']),
                'ledColorsCatalog' => $clean($g['led_colors_catalog']), 'installationCaseIds' => $clean($g['installation_case_ids']), 'issueRefs' => $clean($g['issue_refs']),
                'sourceCatalogPage' => (string) $g['source_catalog_page'], 'verificationStatus' => $g['verification_status'] ?: 'verified',
                'pendingDescription' => $g['pending_description'] ?: null, 'models' => $models, 'powerTypes' => $pts,
            ];
        }

        // ── 설치사례 ──
        $sceneById = [];
        $scenes = [];
        foreach ((new InstallationSceneModel())->ordered()->findAll() as $s) {
            $sceneById[$s['id']] = $s['slug'];
            $scenes[] = ['id' => $s['slug'], 'category' => $catById[$s['category_id']] ?? '', 'nameKo' => $s['name_ko'], 'nameEn' => $s['name_en'] ?: $s['name_ko'],
                'relatedGroupIds' => $s['related_group_ids'] ?? []];
        }
        $installations = [];
        foreach ((new InstallationModel())->ordered()->findAll() as $it) {
            if (! $this->on($it) || $it['image'] === '') {
                continue;
            }
            $installations[] = [
                'id' => $it['slug'], 'category' => $catById[$it['category_id']] ?? '', 'scene' => $sceneById[$it['scene_id'] ?? 0] ?? '',
                'image' => $it['image'], 'thumb' => $it['thumb'] ?: $it['image'], 'w' => $it['w'] ?: null, 'h' => $it['h'] ?: null,
                'altKo' => $it['alt_ko'], 'altEn' => $it['alt_en'], 'titleKo' => $it['title_ko'], 'titleEn' => $it['title_en'], 'descKo' => $it['desc_ko'], 'descEn' => $it['desc_en'],
                'region' => $it['region'], 'project' => $it['project'], 'date' => $it['work_date'], 'client' => $it['client'], 'model' => $it['model'],
                'relatedGroupIds' => $it['related_group_ids'] ?? [], 'sourceCatalogPage' => (string) $it['source_catalog_page'],
            ];
        }

        // ── 인증서 · 지식재산권 ──
        $docs = ['cert' => [], 'ip' => []];
        foreach ((new CertificateModel())->ordered()->findAll() as $c) {
            if (! $this->on($c) || $c['image'] === '' || ! isset($docs[$c['kind']])) {
                continue;
            }
            $docs[$c['kind']][] = [
                'id' => $c['slug'], 'type' => $c['doc_type'], 'nameKo' => $c['name_ko'], 'nameEn' => $c['name_en'], 'image' => $c['image'], 'w' => $c['w'] ?: null, 'h' => $c['h'] ?: null,
                'imageVersion' => $c['image_version'] ?: null, 'issuer' => $c['issuer'], 'issueDate' => $c['issue_date'], 'validUntil' => $c['valid_until'], 'holder' => $c['holder'],
                'appNo' => $c['app_no'], 'regNo' => $c['reg_no'], 'appDate' => $c['app_date'], 'regDate' => $c['reg_date'], 'owner' => $c['owner'],
                'descKo' => $c['desc_ko'], 'descEn' => $c['desc_en'],
            ];
        }

        // ── 자료실 ──
        $downloads = [];
        foreach ((new DownloadModel())->ordered()->findAll() as $d) {
            if (! $this->on($d) || $d['file_path'] === '') {
                continue;
            }
            $downloads[] = ['id' => $d['slug'], 'primary' => (bool) $d['is_primary'], 'titleKo' => $d['title_ko'], 'titleEn' => $d['title_en'], 'descKo' => $d['desc_ko'],
                'descEn' => $d['desc_en'], 'file' => $d['file_path'], 'size' => (int) $d['file_size'], 'date' => $d['file_date']];
        }

        // ── 메뉴 ──
        $navRows = (new NavigationItemModel())->ordered()->findAll();
        $nav = [];
        foreach ($navRows as $n) {
            if ((int) $n['parent_id'] === 0) {
                $nav[$n['id']] = self::navItem($n, $catById);
            }
        }
        foreach ($navRows as $n) {
            if ((int) $n['parent_id'] !== 0 && isset($nav[$n['parent_id']])) {
                $nav[$n['parent_id']]['children'][] = self::navItem($n, $catById);
            }
        }

        // ── 페이지별 SEO ──
        $seo = [];
        foreach ((new SeoPageModel())->findAll() as $s) {
            $seo[$s['page_key']] = ['titleKo' => $s['title_ko'], 'titleEn' => $s['title_en'], 'descKo' => $s['desc_ko'], 'descEn' => $s['desc_en'],
                'ogImage' => $s['og_image'], 'noindex' => (bool) $s['noindex']];
        }

        $primary = null;
        foreach ($downloads as $d) {
            if ($d['primary']) {
                $primary = $d['file'];
                break;
            }
        }

        return [
            'company' => $co,
            'catalog' => $primary ?: ($co['catalogFile'] ?? ''),
            'products' => ['categories' => $categories, 'subcategories' => $subcategories, 'powerTypes' => $powerTypes, 'ledColorNames' => $ledNames, 'groups' => $groups],
            'installations' => ['scenes' => $scenes, 'items' => $installations],
            'certificates' => $docs['cert'],
            'ips' => $docs['ip'],
            'downloads' => $downloads,
            'navigation' => array_values($nav),
            'seo' => $seo,
            'texts' => $txt,
            'preview' => $includeHidden,
        ];
    }

    private static function navItem(array $n, array $catById): array
    {
        return ['id' => $n['item_key'], 'href' => $n['href'], 'labelKo' => $n['label_ko'], 'labelEn' => $n['label_en'], 'visible' => (bool) $n['visible'],
            'categoryId' => $n['category_id'] ? ($catById[$n['category_id']] ?? '__hidden__') : null, 'children' => []];
    }

    /** 'home.hero.title' 형태의 키 목록을 중첩 배열로. */
    public static function unflatten(array $map): array
    {
        $out = [];
        foreach ($map as $key => $value) {
            $ref = &$out;
            foreach (explode('.', $key) as $part) {
                if (! isset($ref[$part]) || ! is_array($ref[$part])) {
                    $ref[$part] = [];
                }
                $ref = &$ref[$part];
            }
            $ref = $value;
            unset($ref);
        }

        return $out;
    }
}
