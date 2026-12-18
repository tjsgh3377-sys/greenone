<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\ProductGroupModel;
use App\Models\SubcategoryModel;

/**
 * 제품 카테고리 관리 (+ 카테고리 안의 세부 분류). 카테고리 하나가 홈페이지 제품 목록 페이지(/ko/{slug}) 하나다.
 */
class Category extends AdminController
{
    /** 카테고리 주소로 쓸 수 없는 이름 (다른 홈페이지 주소와 겹침) */
    private const RESERVED = ['about', 'greeting', 'philosophy', 'certificates', 'location', 'applications', 'resources', 'contact', 'products', 'admin', 'api', 'index', 'sitemap', 'robots'];

    public const CARD_LABELS = ['category' => '카테고리 이름', 'subcategory' => '세부 분류 이름'];

    public function index()
    {
        $counts = [];
        foreach ((new ProductGroupModel())->select('category_id')->findAll() as $g) {
            $counts[$g['category_id']] = ($counts[$g['category_id']] ?? 0) + 1;
        }
        $sub_counts = [];
        foreach ((new SubcategoryModel())->select('category_id')->findAll() as $s) {
            $sub_counts[$s['category_id']] = ($sub_counts[$s['category_id']] ?? 0) + 1;
        }

        return $this->render('category_list', [
            'title'      => '제품 카테고리', 'active' => 'categories',
            'rows'       => (new CategoryModel())->ordered()->findAll(),
            'counts'     => $counts,
            'sub_counts' => $sub_counts,
        ]);
    }

    public function create()
    {
        return $this->render('category_form', ['title' => '카테고리 등록', 'active' => 'categories', 'row' => null, 'subcategories' => []]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new CategoryModel())->find($id) ?? $this->notFound();

        return $this->render('category_form', [
            'title' => '카테고리 수정', 'active' => 'categories', 'row' => $row,
            'subcategories' => (new SubcategoryModel())->where('category_id', $id)->ordered()->findAll(),
        ]);
    }

    public function update(int $id)
    {
        (new CategoryModel())->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $row = (new CategoryModel())->find($id) ?? $this->notFound();
        $n   = (new ProductGroupModel())->where('category_id', $id)->countAllResults();
        if ($n > 0) {
            return $this->failBack("'" . $row['name_ko'] . "' 카테고리에 제품군이 {$n}개 있어 삭제할 수 없습니다. 제품군을 먼저 다른 카테고리로 옮기거나 삭제해 주세요.");
        }
        (new CategoryModel())->delete($id);

        return $this->done('categories', '카테고리를 삭제했습니다.');
    }

    // ───────────── 세부 분류 ─────────────

    public function storeSubcategory()
    {
        $category_id = (int) $this->request->getPost('category_id');
        (new CategoryModel())->find($category_id) ?? $this->notFound();

        return $this->saveSubcategory($category_id, null);
    }

    public function updateSubcategory(int $id)
    {
        $sub = (new SubcategoryModel())->find($id) ?? $this->notFound();

        return $this->saveSubcategory($sub['category_id'], $id);
    }

    public function deleteSubcategory(int $id)
    {
        $sub = (new SubcategoryModel())->find($id) ?? $this->notFound();
        $n   = (new ProductGroupModel())->where('subcategory_id', $id)->countAllResults();
        if ($n > 0) {
            return $this->failBack("'" . $sub['name_ko'] . "' 세부 분류를 쓰는 제품군이 {$n}개 있어 삭제할 수 없습니다. 제품군의 세부 분류를 먼저 바꿔 주세요.");
        }
        (new SubcategoryModel())->delete($id);

        return $this->done('categories/edit/' . $sub['category_id'], '세부 분류를 삭제했습니다.');
    }

    private function saveSubcategory(int $category_id, ?int $id)
    {
        $slug    = make_slug($this->str('slug'), 60);
        $name_ko = $this->str('name_ko', 100);
        if ($slug === '' || $name_ko === '') {
            return $this->subError('세부 분류의 식별자(영문)와 이름(국문)을 입력해 주세요.');
        }
        if ($this->isTaken(new SubcategoryModel(), 'slug', $slug, $id, ['category_id' => $category_id])) {
            return $this->subError('이 카테고리에서 이미 사용 중인 세부 분류 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $row = [
            'category_id' => $category_id,
            'slug'        => $slug,
            'name_ko'     => $name_ko,
            'name_en'     => $this->str('name_en', 100),
            'sort_order'  => $this->num('sort_order'),
        ];
        $model = new SubcategoryModel();
        if ($id === null) {
            $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('categories/edit/' . $category_id, '세부 분류를 저장했습니다.');
    }

    /** 세부 분류 오류: 입력값을 되돌려 주지 않는다(위쪽 카테고리 입력 칸과 이름이 겹치므로) */
    private function subError(string $message)
    {
        return redirect()->back()->with('errors', [$message]);
    }

    private function save(?int $id)
    {
        $name_ko = $this->str('name_ko', 100);
        if ($name_ko === '') {
            return $this->failBack('카테고리 이름(국문)을 입력해 주세요.');
        }
        $slug = make_slug($this->str('slug'), 60) ?: make_slug($this->str('name_en'), 60);
        if ($slug === '') {
            return $this->failBack('식별자(영문)를 입력해 주세요. 홈페이지 주소에 사용됩니다.');
        }
        if (in_array($slug, self::RESERVED, true)) {
            return $this->failBack('홈페이지의 다른 주소와 겹쳐 쓸 수 없는 식별자입니다: ' . $slug);
        }
        if ($this->isTaken(new CategoryModel(), 'slug', $slug, $id)) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $label = (string) $this->request->getPost('card_label');
        $cols  = (int) $this->request->getPost('grid_columns');
        $row   = [
            'slug'              => $slug,
            'name_ko'           => $name_ko,
            'name_en'           => $this->str('name_en', 100),
            'eyebrow'           => $this->str('eyebrow', 100),
            'lead_ko'           => $this->str('lead_ko'),
            'lead_en'           => $this->str('lead_en'),
            'seo_title_ko'      => $this->str('seo_title_ko', 200),
            'seo_title_en'      => $this->str('seo_title_en', 200),
            'seo_desc_ko'       => $this->str('seo_desc_ko'),
            'seo_desc_en'       => $this->str('seo_desc_en'),
            'card_label'        => isset(self::CARD_LABELS[$label]) ? $label : 'category',
            'show_power_filter' => $this->flag('show_power_filter'),
            'grid_columns'      => in_array($cols, [3, 4], true) ? $cols : 3,
            'sort_order'        => $this->num('sort_order'),
            'published'         => $this->flag('published'),
        ];
        $model = new CategoryModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('categories/edit/' . $id);
    }
}
