<?php

namespace App\Database\Seeds;

use App\Libraries\SiteData;
use CodeIgniter\Database\Seeder;

/**
 * 기존 정적 사이트의 콘텐츠(data/*.json)를 DB 로 옮기는 최초 1회용 Seeder.
 *
 *   php spark db:seed InitialDataSeeder
 *
 * - 이미 데이터가 있으면 아무것도 하지 않는다(중복 방지). 다시 넣으려면 `php spark migrate:refresh` 후 실행.
 * - 파일 경로 변환: assets/img/ → images/, assets/docs/ → uploads/docs/ (public/ 기준 상대 경로)
 */
class InitialDataSeeder extends Seeder
{
    private string $dir;
    private string $now;
    private array $categoryIds = [];
    private array $subcategoryIds = [];
    private array $sceneIds = [];

    public function run(): void
    {
        $this->dir = __DIR__ . '/data/';
        $this->now = date('Y-m-d H:i:s');

        if ($this->db->table('categories')->countAllResults() > 0) {
            echo "이미 데이터가 있어 건너뜁니다. 처음부터 다시 넣으려면 php spark migrate:refresh 후 실행하세요.\n";

            return;
        }

        $this->db->transStart();
        $this->seedSettings();
        $this->seedTexts();
        $this->seedProducts();
        $this->seedInstallations();
        $this->seedCertificates();
        $this->seedDownloads();
        $this->seedNavigation();
        $this->seedSeo();
        $this->db->transComplete();

        SiteData::clearCache();
        echo "완료: 카테고리 " . count($this->categoryIds) . ", 제품군 " . $this->db->table('product_groups')->countAllResults()
            . ", 모델 " . $this->db->table('products')->countAllResults() . ", 설치사례 " . $this->db->table('installations')->countAllResults()
            . ", 인증서 " . $this->db->table('certificates')->countAllResults() . "\n";
    }

    private function load(string $name): array
    {
        $file = $this->dir . $name;

        return is_file($file) ? json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) : [];
    }

    /** 기존 경로를 CI4 public/ 기준 상대 경로로 바꾼다. */
    private function path(?string $p): string
    {
        $p = (string) $p;

        return str_starts_with($p, 'assets/img/') ? 'images/' . substr($p, 11)
            : (str_starts_with($p, 'assets/docs/') ? 'uploads/docs/' . substr($p, 12) : $p);
    }

    private function img(?array $im): ?array
    {
        if (! $im) {
            return null;
        }
        foreach (['src', 'src900'] as $k) {
            if (isset($im[$k])) {
                $im[$k] = $this->path($im[$k]);
            }
        }

        return $im;
    }

    private function insert(string $table, array $row, bool $soft = true): int
    {
        $row['created_at'] = $this->now;
        $row['updated_at'] = $this->now;
        foreach ($row as $k => $v) {
            if (is_array($v)) {
                $row[$k] = json_encode($v, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($v)) {
                $row[$k] = (int) $v;
            } elseif ($v === null) {
                unset($row[$k]); // 컬럼 기본값 사용 (VARCHAR = '', TEXT·선택 INT = NULL)
            }
        }
        $this->db->table($table)->insert($row);

        return (int) $this->db->insertID();
    }

    private static function on(array $x): bool
    {
        return ($x['published'] ?? true) && empty($x['deleted']);
    }

    private function seedSettings(): void
    {
        $co = $this->load('company.json');
        foreach ($co as $k => $v) {
            if ($k === 'site' || str_starts_with($k, '_')) {
                continue;
            }
            $this->setting('company.' . $k, $k === 'catalogFile' ? $this->path($v) : $v);
        }
        foreach ($co['site'] ?? [] as $k => $v) {
            if (str_starts_with($k, '_')) {
                continue;
            }
            if ($k === 'siteUrl') {
                continue; // CI4 에서는 .env 의 app.baseURL 을 사용
            }
            if ($k === 'heroImage') {
                $v = $this->img($v);
            } elseif ($k === 'homeImages') {
                $v = array_map(fn ($im) => $this->img($im), $v);
            }
            $this->setting('site.' . $k, $v);
        }
        $pr = $this->load('products.json');
        $this->setting('products.powerTypes', $pr['powerTypes']);
        $this->setting('products.ledColorNames', $pr['ledColorNames']);
    }

    private function setting(string $key, mixed $value): void
    {
        $this->insert('settings', ['setting_key' => $key, 'setting_value' => json_encode($value, JSON_UNESCAPED_UNICODE)], false);
    }

    /** 문구(ko.json / en.json)를 키 단위로 펼쳐 저장. 배열은 JSON 그대로. */
    private function seedTexts(): void
    {
        $extra = [
            'ko' => [
                'contact.formTitle' => '온라인 문의',
                'contact.formNote'  => '아래 양식을 보내 주시면 담당자가 확인 후 연락드립니다.',
                'contact.fSubmit'   => '문의 보내기',
                'contact.fFallback' => '전송이 되지 않으면 {email} 로 직접 보내주세요.',
                'contact.fEmail'    => '이메일',
                'contact.fAgree'    => '문의 답변을 위한 개인정보(이름, 연락처, 이메일) 수집·이용에 동의합니다. 수집한 정보는 답변 완료 후 1년간 보관 후 파기합니다.',
                'contact.sending'   => '보내는 중…',
                'contact.sent'      => '문의가 접수되었습니다. 확인 후 연락드리겠습니다.',
                'contact.failed'    => '전송하지 못했습니다. 잠시 후 다시 시도하거나 {email} 로 보내주세요.',
            ],
            'en' => [
                'contact.formTitle' => 'Online inquiry',
                'contact.formNote'  => 'Send us the form below and our team will get back to you.',
                'contact.fSubmit'   => 'Send inquiry',
                'contact.fFallback' => 'If the form does not work, please write to {email} directly.',
                'contact.fEmail'    => 'E-mail',
                'contact.fAgree'    => 'I agree to the collection and use of my personal information (name, phone, e-mail) to answer this inquiry. It is kept for one year after the reply and then deleted.',
                'contact.sending'   => 'Sending…',
                'contact.sent'      => 'Thank you. Your inquiry has been received and we will contact you shortly.',
                'contact.failed'    => 'Your inquiry could not be sent. Please try again later or write to {email}.',
            ],
        ];
        foreach (['ko', 'en'] as $lang) {
            $flat = [];
            $this->flatten($this->load($lang . '.json'), '', $flat);
            $flat = array_merge($flat, $extra[$lang]);
            foreach ($flat as $k => $v) {
                $this->insert('site_texts', ['lang' => $lang, 'text_key' => $k, 'text_value' => json_encode($v, JSON_UNESCAPED_UNICODE)], false);
            }
        }
    }

    private function flatten(array $d, string $prefix, array &$out): void
    {
        foreach ($d as $k => $v) {
            if (is_array($v) && ! array_is_list($v)) {
                $this->flatten($v, $prefix . $k . '.', $out);
            } else {
                $out[$prefix . $k] = $v;
            }
        }
    }

    private function seedProducts(): void
    {
        $pr = $this->load('products.json');
        foreach ($pr['categories'] as $i => $c) {
            $this->categoryIds[$c['id']] = $this->insert('categories', [
                'slug' => $c['id'], 'name_ko' => $c['nameKo'], 'name_en' => $c['nameEn'] ?? '', 'eyebrow' => $c['eyebrow'] ?? '',
                'lead_ko' => $c['leadKo'] ?? '', 'lead_en' => $c['leadEn'] ?? '', 'seo_title_ko' => $c['seoTitleKo'] ?? '', 'seo_title_en' => $c['seoTitleEn'] ?? '',
                'seo_desc_ko' => $c['seoDescKo'] ?? '', 'seo_desc_en' => $c['seoDescEn'] ?? '', 'card_label' => $c['cardLabel'] ?? 'category',
                'show_power_filter' => ! empty($c['showPowerFilter']), 'grid_columns' => (int) ($c['columns'] ?? 3), 'sort_order' => $i + 1,
                'published' => self::on($c),
            ]);
        }
        foreach ($pr['subcategories'] as $i => $s) {
            $this->subcategoryIds[$s['id'] . '@' . $s['category']] = $this->insert('subcategories', [
                'category_id' => $this->categoryIds[$s['category']] ?? 0, 'slug' => $s['id'], 'name_ko' => $s['nameKo'], 'name_en' => $s['nameEn'] ?? '',
                'sort_order' => $i + 1,
            ]);
        }
        foreach ($pr['groups'] as $gi => $g) {
            $gid = $this->insert('product_groups', [
                'category_id' => $this->categoryIds[$g['category']] ?? 0,
                'subcategory_id' => $this->subcategoryIds[($g['subcategory'] ?? '') . '@' . $g['category']] ?? null,
                'slug' => $g['id'], 'name_ko' => $g['nameKo'], 'name_en' => $g['nameEn'] ?? '',
                'description_ko' => $g['descriptionKo'] ?? [], 'description_en' => $g['descriptionEn'] ?? [],
                'led_colors_catalog' => $g['ledColorsCatalog'] ?? [], 'installation_case_ids' => $g['installationCaseIds'] ?? [],
                'issue_refs' => $g['issueRefs'] ?? [], 'verification_status' => $g['verificationStatus'] ?? 'verified',
                'pending_description' => $g['pendingDescription'] ?? null, 'source_catalog_page' => (string) ($g['sourceCatalogPage'] ?? ''),
                'extra_data' => array_filter(['catalogTitle' => $g['catalogTitle'] ?? null, 'catalogProductName' => $g['catalogProductName'] ?? null, 'sourcePdfPage' => $g['sourcePdfPage'] ?? null]),
                'sort_order' => $gi + 1, 'published' => self::on($g),
            ]);
            foreach ($g['models'] ?? [] as $mi => $m) {
                $pid = $this->insert('products', [
                    'group_id' => $gid, 'slug' => $m['id'], 'model' => $m['model'] ?? '', 'name_ko' => $m['nameKo'] ?? '', 'name_en' => $m['nameEn'] ?? '',
                    'power_type' => $m['powerType'] ?? 'unconfirmed', 'led_colors' => $m['ledColors'] ?? [], 'procurement_id' => (string) ($m['procurementId'] ?? ''),
                    'price' => isset($m['price']) && is_numeric($m['price']) ? (int) $m['price'] : null, 'price_basis' => $m['priceBasis'] ?? '', 'price_note' => $m['priceNote'] ?? '',
                    'specifications' => $m['specifications'] ?? [], 'model_source' => $m['modelSource'] ?? null, 'power_type_catalog' => $m['powerTypeCatalog'] ?? null,
                    'verification_status' => $m['verificationStatus'] ?? 'verified', 'issue_refs' => $m['issueRefs'] ?? [],
                    'source_catalog_page' => (string) ($m['sourceCatalogPage'] ?? ''), 'extra_data' => array_filter(['sourcePdfPage' => $m['sourcePdfPage'] ?? null]),
                    'sort_order' => $mi + 1, 'published' => self::on($m),
                ]);
                foreach ($m['images'] ?? [] as $ii => $im) {
                    $this->insert('product_images', [
                        'product_id' => $pid, 'src' => $this->path($im['src'] ?? ''), 'w' => (int) ($im['w'] ?? 0), 'h' => (int) ($im['h'] ?? 0),
                        'alt_ko' => $im['altKo'] ?? '', 'alt_en' => $im['altEn'] ?? '', 'sort_order' => $ii + 1,
                    ]);
                }
            }
        }
    }

    private function seedInstallations(): void
    {
        $ins = $this->load('installations.json');
        foreach ($ins['scenes'] as $i => $s) {
            $this->sceneIds[$s['id']] = $this->insert('installation_scenes', [
                'category_id' => $this->categoryIds[$s['category']] ?? 0, 'slug' => $s['id'], 'name_ko' => $s['nameKo'], 'name_en' => $s['nameEn'] ?? '',
                'source_catalog_pages' => $s['sourceCatalogPages'] ?? [], 'related_group_ids' => $s['relatedGroupIds'] ?? [], 'sort_order' => $i + 1,
            ]);
        }
        foreach ($ins['items'] as $i => $it) {
            $this->insert('installations', [
                'category_id' => $this->categoryIds[$it['category'] ?? ''] ?? 0, 'scene_id' => $this->sceneIds[$it['scene'] ?? ''] ?? null, 'slug' => $it['id'],
                'image' => $this->path($it['image'] ?? ''), 'thumb' => $this->path($it['thumb'] ?? ($it['image'] ?? '')), 'w' => (int) ($it['w'] ?? 0), 'h' => (int) ($it['h'] ?? 0),
                'orientation' => $it['orientation'] ?? '', 'alt_ko' => $it['altKo'] ?? '', 'alt_en' => $it['altEn'] ?? '', 'title_ko' => $it['titleKo'] ?? '', 'title_en' => $it['titleEn'] ?? '',
                'desc_ko' => $it['descKo'] ?? '', 'desc_en' => $it['descEn'] ?? '', 'region' => $it['region'] ?? '', 'project' => $it['project'] ?? '', 'client' => $it['client'] ?? '',
                'model' => $it['model'] ?? '', 'work_date' => $it['date'] ?? '', 'related_group_ids' => $it['relatedGroupIds'] ?? [],
                'source_catalog_page' => (string) ($it['sourceCatalogPage'] ?? ''), 'extra_data' => array_filter(['sourcePdfPage' => $it['sourcePdfPage'] ?? null]),
                'sort_order' => $i + 1, 'published' => self::on($it),
            ]);
        }
    }

    private function seedCertificates(): void
    {
        foreach (['cert' => 'certificates.json', 'ip' => 'intellectual-properties.json'] as $kind => $file) {
            foreach ($this->load($file)['items'] ?? [] as $i => $c) {
                $this->insert('certificates', [
                    'kind' => $kind, 'doc_type' => $c['type'] ?? ($kind === 'cert' ? 'certificate' : 'patent'), 'slug' => $c['id'], 'name_ko' => $c['nameKo'] ?? '', 'name_en' => $c['nameEn'] ?? '',
                    'image' => $this->path($c['image'] ?? ''), 'w' => (int) ($c['w'] ?? 0), 'h' => (int) ($c['h'] ?? 0), 'image_version' => (int) ($c['imageVersion'] ?? 0),
                    'issuer' => $c['issuer'] ?? '', 'issue_date' => $c['issueDate'] ?? '', 'valid_until' => $c['validUntil'] ?? '', 'holder' => $c['holder'] ?? '',
                    'app_no' => $c['appNo'] ?? '', 'reg_no' => $c['regNo'] ?? '', 'app_date' => $c['appDate'] ?? '', 'reg_date' => $c['regDate'] ?? '', 'owner' => $c['owner'] ?? '',
                    'desc_ko' => $c['descKo'] ?? '', 'desc_en' => $c['descEn'] ?? '', 'sort_order' => $i + 1, 'published' => self::on($c),
                ]);
            }
        }
    }

    private function seedDownloads(): void
    {
        foreach ($this->load('downloads.json')['items'] ?? [] as $i => $d) {
            $path = $this->path($d['file'] ?? '');
            $full = FCPATH . $path;
            $this->insert('downloads', [
                'slug' => $d['id'], 'title_ko' => $d['titleKo'] ?? '', 'title_en' => $d['titleEn'] ?? '', 'desc_ko' => $d['descKo'] ?? '', 'desc_en' => $d['descEn'] ?? '',
                'file_path' => $path, 'file_size' => is_file($full) ? filesize($full) : 0, 'file_date' => $d['date'] ?? '', 'is_primary' => ! empty($d['primary']),
                'sort_order' => $i + 1, 'published' => self::on($d),
            ]);
        }
    }

    private function seedNavigation(): void
    {
        $order = 0;
        foreach ($this->load('navigation.json')['items'] ?? [] as $it) {
            $pid = $this->navItem($it, 0, ++$order);
            foreach ($it['children'] ?? [] as $ch) {
                $this->navItem($ch, $pid, ++$order);
            }
        }
    }

    private function navItem(array $it, int $parentId, int $order): int
    {
        return $this->insert('navigation_items', [
            'parent_id' => $parentId, 'item_key' => $it['id'], 'href' => $it['href'] ?? '', 'label_ko' => $it['labelKo'] ?? '', 'label_en' => $it['labelEn'] ?? '',
            'category_id' => isset($it['categoryId']) ? ($this->categoryIds[$it['categoryId']] ?? null) : null, 'visible' => $it['visible'] ?? true, 'sort_order' => $order,
        ]);
    }

    private function seedSeo(): void
    {
        foreach ($this->load('seo.json')['pages'] ?? [] as $path => $s) {
            $this->insert('seo_pages', [
                'page_key' => preg_replace('/\.html$/', '', $path), 'title_ko' => $s['titleKo'] ?? '', 'title_en' => $s['titleEn'] ?? '', 'desc_ko' => $s['descKo'] ?? '',
                'desc_en' => $s['descEn'] ?? '', 'og_image' => $this->path($s['ogImage'] ?? ''), 'noindex' => ! empty($s['noindex']),
            ]);
        }
    }
}
