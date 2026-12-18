<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\InstallationModel;
use App\Models\ProductGroupModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\SettingModel;
use App\Models\SubcategoryModel;

/**
 * 제품군 관리 — 제품 상세페이지 하나(/ko/products/{slug})가 제품군 하나다. 모델(Product)은 제품군 아래에 등록한다.
 */
class ProductGroup extends AdminController
{
    /** 카탈로그 표기 확인 상태 */
    public const VERIFY = ['verified' => '확인 완료', 'review' => '확인 필요 (검토 중)'];

    public function index()
    {
        $category_id = (int) $this->request->getGet('category');
        $model       = new ProductGroupModel();
        if ($category_id > 0) {
            $model->where('category_id', $category_id);
        }
        $groups = $model->ordered()->findAll();

        // 모델 수 · 첫 모델의 첫 이미지
        $counts = [];
        $first_product = [];
        foreach ((new ProductModel())->select('id, group_id')->ordered()->findAll() as $p) {
            $counts[$p['group_id']] = ($counts[$p['group_id']] ?? 0) + 1;
            $first_product[$p['group_id']] ??= $p['id'];
        }
        $first_image = [];
        foreach ((new ProductImageModel())->select('product_id, src')->ordered()->findAll() as $im) {
            $first_image[$im['product_id']] ??= $im['src'];
        }
        $thumbs = [];
        foreach ($first_product as $gid => $pid) {
            $thumbs[$gid] = $first_image[$pid] ?? '';
        }

        return $this->render('product_group_list', [
            'title'       => '제품 관리', 'active' => 'product-groups',
            'categories'  => (new CategoryModel())->ordered()->findAll(),
            'category_id' => $category_id,
            'groups'      => $groups,
            'counts'      => $counts,
            'thumbs'      => $thumbs,
        ]);
    }

    public function create()
    {
        return $this->render('product_group_form', $this->formData(null) + ['title' => '제품군 등록']);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new ProductGroupModel())->find($id) ?? $this->notFound();

        return $this->render('product_group_form', $this->formData($row) + ['title' => '제품군 수정']);
    }

    public function update(int $id)
    {
        (new ProductGroupModel())->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        (new ProductGroupModel())->find($id) ?? $this->notFound();
        (new ProductGroupModel())->delete($id);

        return $this->done('product-groups', '제품군을 삭제했습니다.');
    }

    private function formData(?array $row): array
    {
        $models = [];
        if ($row !== null) {
            $models = (new ProductModel())->where('group_id', $row['id'])->ordered()->findAll();
        }

        return [
            'active'        => 'product-groups',
            'row'           => $row,
            'categories'    => (new CategoryModel())->ordered()->findAll(),
            'subcategories' => (new SubcategoryModel())->ordered()->findAll(),
            'installations' => (new InstallationModel())->select('id, slug, thumb, image, title_ko, alt_ko, category_id, scene_id')->ordered()->findAll(),
            'models'        => $models,
            'power_types'   => (array) (new SettingModel())->getValue('products.powerTypes', []),
            'default_category' => (int) $this->request->getGet('category'),
        ];
    }

    private function save(?int $id)
    {
        $category_id = (int) $this->request->getPost('category_id');
        if ($category_id <= 0 || (new CategoryModel())->find($category_id) === null) {
            return $this->failBack('카테고리를 선택해 주세요.');
        }
        $subcategory_id = (int) $this->request->getPost('subcategory_id');
        if ($subcategory_id > 0) {
            $sub = (new SubcategoryModel())->find($subcategory_id);
            if ($sub === null || $sub['category_id'] !== $category_id) {
                return $this->failBack('세부 분류가 선택한 카테고리에 속하지 않습니다.');
            }
        }
        $name_ko = $this->str('name_ko', 200);
        $name_en = $this->str('name_en', 200);
        if ($name_ko === '') {
            return $this->failBack('제품군 이름(국문)을 입력해 주세요.');
        }
        $slug = make_slug($this->str('slug'), 80) ?: make_slug($name_en, 80);
        if ($slug === '') {
            return $this->failBack('식별자(영문)를 입력해 주세요. 홈페이지 주소에 사용됩니다.');
        }
        if ($this->isTaken(new ProductGroupModel(), 'slug', $slug, $id)) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $verify = (string) $this->request->getPost('verification_status');

        $row = [
            'category_id'           => $category_id,
            'subcategory_id'        => $subcategory_id > 0 ? $subcategory_id : null,
            'slug'                  => $slug,
            'name_ko'               => $name_ko,
            'name_en'               => $name_en,
            'description_ko'        => lines_to_array($this->str('description_ko')),
            'description_en'        => lines_to_array($this->str('description_en')),
            'led_colors_catalog'    => lines_to_array($this->str('led_colors_catalog')),
            'installation_case_ids' => $this->strList('installation_case_ids'),
            'issue_refs'            => lines_to_array($this->str('issue_refs')),
            'verification_status'   => isset(self::VERIFY[$verify]) ? $verify : 'verified',
            'source_catalog_page'   => $this->str('source_catalog_page', 20),
            'sort_order'            => $this->num('sort_order'),
            'published'             => $this->flag('published'),
        ];
        // extra_data · pending_description 은 관리자 화면에서 다루지 않으므로 수정 시 그대로 둔다.
        $model = new ProductGroupModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('product-groups/edit/' . $id);
    }
}
