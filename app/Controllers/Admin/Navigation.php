<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\NavigationItemModel;

/**
 * 메뉴 관리 — 상단 메뉴 · 모바일 메뉴 · 푸터가 함께 쓴다. 2단계(상위 메뉴 → 하위 메뉴)까지.
 */
class Navigation extends AdminController
{
    public function index()
    {
        return $this->render('navigation_list', [
            'title'      => '메뉴 관리', 'active' => 'navigation',
            'rows'       => (new NavigationItemModel())->ordered()->findAll(),
            'categories' => (new CategoryModel())->ordered()->findAll(),
        ]);
    }

    public function create()
    {
        return $this->render('navigation_form', $this->formData(null) + ['title' => '메뉴 추가']);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new NavigationItemModel())->find($id) ?? $this->notFound();

        return $this->render('navigation_form', $this->formData($row) + ['title' => '메뉴 수정']);
    }

    public function update(int $id)
    {
        (new NavigationItemModel())->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $row = (new NavigationItemModel())->find($id) ?? $this->notFound();
        if ((new NavigationItemModel())->where('parent_id', $id)->countAllResults() > 0) {
            return $this->failBack("'" . ($row['label_ko'] ?: $row['item_key']) . "' 메뉴에 하위 메뉴가 있어 삭제할 수 없습니다. 하위 메뉴를 먼저 옮기거나 삭제해 주세요.");
        }
        (new NavigationItemModel())->delete($id);

        return $this->done('navigation', '메뉴를 삭제했습니다.');
    }

    private function formData(?array $row): array
    {
        $parents = (new NavigationItemModel())->where('parent_id', 0)->ordered()->findAll();
        if ($row !== null) {
            $parents = array_values(array_filter($parents, static fn ($p) => $p['id'] !== $row['id']));
        }

        return [
            'active'     => 'navigation',
            'row'        => $row,
            'parents'    => $parents,
            'categories' => (new CategoryModel())->ordered()->findAll(),
            'has_children' => $row !== null && (new NavigationItemModel())->where('parent_id', $row['id'])->countAllResults() > 0,
        ];
    }

    private function save(?int $id)
    {
        $item_key = substr((string) preg_replace('/[^A-Za-z0-9_-]/', '', $this->str('item_key')), 0, 60);
        if ($item_key === '') {
            return $this->failBack('메뉴 키(영문)를 입력해 주세요. 예: about, roadStud');
        }
        if ($this->isTaken(new NavigationItemModel(), 'item_key', $item_key, $id)) {
            return $this->failBack('이미 사용 중인 메뉴 키입니다(삭제한 항목 포함): ' . $item_key);
        }
        $parent_id = (int) $this->request->getPost('parent_id');
        if ($parent_id > 0) {
            $parent = (new NavigationItemModel())->find($parent_id);
            if ($parent === null || $parent['parent_id'] !== 0 || $parent_id === $id) {
                return $this->failBack('상위 메뉴를 다시 선택해 주세요.');
            }
            if ($id !== null && (new NavigationItemModel())->where('parent_id', $id)->countAllResults() > 0) {
                return $this->failBack('하위 메뉴가 있는 메뉴는 다른 메뉴 아래로 옮길 수 없습니다(메뉴는 2단계까지).');
            }
        }
        $category_id = (int) $this->request->getPost('category_id');
        if ($category_id > 0 && (new CategoryModel())->find($category_id) === null) {
            $category_id = 0;
        }
        $href = $this->str('href', 255);
        if (preg_match('#^\s*(javascript|data|vbscript):#i', $href)) {
            return $this->failBack('사용할 수 없는 링크 주소입니다.');
        }
        $row = [
            'parent_id'   => max(0, $parent_id),
            'item_key'    => $item_key,
            'href'        => $href,
            'label_ko'    => $this->str('label_ko', 100),
            'label_en'    => $this->str('label_en', 100),
            'category_id' => $category_id > 0 ? $category_id : null,
            'visible'     => $this->flag('visible'),
            'sort_order'  => $this->num('sort_order'),
        ];
        if ($row['label_ko'] === '' && $row['category_id'] === null) {
            return $this->failBack('메뉴 이름(국문)을 입력해 주세요.');
        }
        $model = new NavigationItemModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('navigation/edit/' . $id);
    }
}
