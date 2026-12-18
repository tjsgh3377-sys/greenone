<?php

namespace App\Controllers\Admin;

use App\Models\ProductGroupModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\SettingModel;
use RuntimeException;

/**
 * 제품 모델(규격) 관리 — 제품군 아래 모델 하나. 사양표·이미지·전원 방식·LED 색상을 관리한다.
 */
class Product extends AdminController
{
    /** 사양 항목 (key => 이름). '' 는 직접 입력 */
    public const SPEC_KEYS = [
        'lightingDevice'   => '조명장치',
        'powerSupply'      => '전원장치',
        'materials'        => '주요 재질',
        'size'             => '크기',
        'lightingMethod'   => '점등방식',
        'powerConsumption' => '소비전력',
        ''                 => '직접 입력',
    ];

    public function create(int $group_id)
    {
        $group = (new ProductGroupModel())->find($group_id) ?? $this->notFound();

        return $this->render('product_form', $this->formData($group, null) + ['title' => '모델 추가']);
    }

    public function store()
    {
        $group = (new ProductGroupModel())->find((int) $this->request->getPost('group_id')) ?? $this->notFound();

        return $this->save($group, null);
    }

    public function edit(int $id)
    {
        $row   = (new ProductModel())->find($id) ?? $this->notFound();
        $group = (new ProductGroupModel())->withDeleted()->find($row['group_id']) ?? $this->notFound();

        return $this->render('product_form', $this->formData($group, $row) + ['title' => '모델 수정']);
    }

    public function update(int $id)
    {
        $row   = (new ProductModel())->find($id) ?? $this->notFound();
        $group = (new ProductGroupModel())->withDeleted()->find($row['group_id']) ?? $this->notFound();

        return $this->save($group, $id);
    }

    public function delete(int $id)
    {
        $row = (new ProductModel())->find($id) ?? $this->notFound();
        (new ProductModel())->delete($id);

        return $this->done('product-groups/edit/' . $row['group_id'], '모델을 삭제했습니다.');
    }

    /** 모델 이미지 한 장 삭제 (업로드한 파일이면 파일도 지운다. 기본 images/ 파일은 남긴다) */
    public function deleteImage(int $id)
    {
        $model = new ProductImageModel();
        $image = $model->find($id) ?? $this->notFound();
        $model->delete($id);
        $this->uploader()->remove($image['src']);

        return $this->done('products/edit/' . $image['product_id'], '이미지를 삭제했습니다.');
    }

    private function formData(array $group, ?array $row): array
    {
        $settings = new SettingModel();

        return [
            'active'      => 'product-groups',
            'group'       => $group,
            'row'         => $row,
            'images'      => $row ? (new ProductImageModel())->where('product_id', $row['id'])->ordered()->findAll() : [],
            'power_types' => (array) $settings->getValue('products.powerTypes', []),
            'led_names'   => (array) $settings->getValue('products.ledColorNames', []),
        ];
    }

    private function save(array $group, ?int $id)
    {
        $settings    = new SettingModel();
        $power_types = (array) $settings->getValue('products.powerTypes', []);
        $led_names   = (array) $settings->getValue('products.ledColorNames', []);

        $model_name = $this->str('model', 100);
        if ($model_name === '') {
            return $this->failBack('모델명을 입력해 주세요.');
        }
        $slug = make_slug($this->str('slug'), 80) ?: make_slug($model_name, 80);
        if ($slug === '') {
            return $this->failBack('식별자(영문)를 입력해 주세요.');
        }
        if ($this->isTaken(new ProductModel(), 'slug', $slug, $id)) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $power = (string) $this->request->getPost('power_type');
        $price = preg_replace('/[^0-9]/', '', $this->str('price'));
        $verify = (string) $this->request->getPost('verification_status');
        $picked = $this->strList('led_colors');

        $row = [
            'group_id'            => $group['id'],
            'slug'                => $slug,
            'model'               => $model_name,
            'name_ko'             => $this->str('name_ko', 200),
            'name_en'             => $this->str('name_en', 200),
            'power_type'          => isset($power_types[$power]) ? $power : 'unconfirmed',
            'led_colors'          => array_values(array_filter(array_keys($led_names), static fn ($k) => in_array((string) $k, $picked, true))),
            'procurement_id'      => $this->str('procurement_id', 50),
            'price'               => $price !== '' ? min((int) $price, 4294967295) : null,
            'price_basis'         => $this->str('price_basis', 200),
            'price_note'          => $this->str('price_note', 200),
            'specifications'      => $this->specsFromPost(),
            'verification_status' => isset(ProductGroup::VERIFY[$verify]) ? $verify : 'verified',
            'source_catalog_page' => $this->str('source_catalog_page', 20),
            'sort_order'          => $this->num('sort_order'),
            'published'           => $this->flag('published'),
        ];

        // 새 이미지는 검증을 모두 통과한 뒤 저장
        $new_image = null;
        if ($this->hasFile('image')) {
            try {
                $new_image = $this->uploader()->image($this->request->getFile('image'), 'products/' . $group['slug'], $slug, [['max' => 1200, 'q' => 88]])[0];
            } catch (RuntimeException $e) {
                return $this->failBack($e->getMessage());
            }
        }

        // model_source · power_type_catalog · issue_refs · extra_data 는 화면에서 다루지 않으므로 수정 시 그대로 둔다.
        $model = new ProductModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        // 기존 이미지 대체 텍스트 · 순서
        $images     = new ProductImageModel();
        $image_post = (array) ($this->request->getPost('images') ?? []);
        $max_order  = 0;
        foreach ($images->where('product_id', $id)->findAll() as $im) {
            $max_order = max($max_order, $im['sort_order']);
            $in        = $image_post[$im['id']] ?? null;
            if (! is_array($in)) {
                continue;
            }
            $images->update($im['id'], [
                'alt_ko'     => mb_substr(trim((string) ($in['alt_ko'] ?? '')), 0, 255),
                'alt_en'     => mb_substr(trim((string) ($in['alt_en'] ?? '')), 0, 255),
                'sort_order' => max(0, (int) ($in['sort_order'] ?? 0)),
            ]);
            $max_order = max($max_order, (int) ($in['sort_order'] ?? 0));
        }
        if ($new_image !== null) {
            $images->insert([
                'product_id' => $id,
                'src'        => $new_image['src'],
                'w'          => $new_image['w'],
                'h'          => $new_image['h'],
                'alt_ko'     => $this->str('new_alt_ko', 255),
                'alt_en'     => $this->str('new_alt_en', 255),
                'sort_order' => $max_order + 1,
            ]);
        }

        return $this->done('products/edit/' . $id);
    }

    /**
     * 사양표 입력 → [{key, labelKo?, labelEn?, ko, en, hidden?}, …] (화면 순서대로, 빈 행 제외)
     */
    private function specsFromPost(): array
    {
        $out = [];
        foreach ((array) ($this->request->getPost('specs') ?? []) as $s) {
            if (! is_array($s)) {
                continue;
            }
            $key = (string) ($s['key'] ?? '');
            $key = isset(self::SPEC_KEYS[$key]) ? $key : '';
            $f   = static fn (string $k, int $max = 500) => mb_substr(trim((string) ($s[$k] ?? '')), 0, $max);
            $item = ['key' => $key];
            // 항목 이름: 직접 입력 항목용 (기본 항목에 넣으면 기본 이름 대신 표시)
            if (($l = $f('labelKo', 100)) !== '') {
                $item['labelKo'] = $l;
            }
            if (($l = $f('labelEn', 100)) !== '') {
                $item['labelEn'] = $l;
            }
            $item['ko'] = $f('ko');
            $item['en'] = $f('en');
            if ($item['ko'] === '' && $item['en'] === '' && ! isset($item['labelKo']) && ! isset($item['labelEn'])) {
                continue;
            }
            if (! empty($s['hidden'])) {
                $item['hidden'] = true;
            }
            $out[] = $item;
        }

        return $out;
    }
}
