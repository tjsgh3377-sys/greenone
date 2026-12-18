<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\InstallationModel;
use App\Models\InstallationSceneModel;
use App\Models\ProductGroupModel;

/**
 * 설치사례 유형 (횡단보도, 교량 …) — 한 화면에서 행마다 수정·삭제, 아래에서 추가.
 */
class InstallationScene extends AdminController
{
    public function index()
    {
        $counts = [];
        foreach ((new InstallationModel())->select('scene_id')->where('scene_id IS NOT NULL')->findAll() as $it) {
            $counts[$it['scene_id']] = ($counts[$it['scene_id']] ?? 0) + 1;
        }

        return $this->render('installation_scene_list', [
            'title'      => '설치사례 유형', 'active' => 'installation-scenes',
            'rows'       => (new InstallationSceneModel())->ordered()->findAll(),
            'categories' => (new CategoryModel())->ordered()->findAll(),
            'groups'     => (new ProductGroupModel())->select('id, slug, name_ko, category_id')->ordered()->findAll(),
            'counts'     => $counts,
        ]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        (new InstallationSceneModel())->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $row = (new InstallationSceneModel())->find($id) ?? $this->notFound();
        $n   = (new InstallationModel())->where('scene_id', $id)->countAllResults();
        if ($n > 0) {
            return $this->fail("'" . $row['name_ko'] . "' 유형을 쓰는 설치사례가 {$n}건 있어 삭제할 수 없습니다. 설치사례의 유형을 먼저 바꿔 주세요.");
        }
        (new InstallationSceneModel())->delete($id);

        return $this->done('installation-scenes', '유형을 삭제했습니다.');
    }

    private function save(?int $id)
    {
        $category_id = (int) $this->request->getPost('category_id');
        if ($category_id <= 0 || (new CategoryModel())->find($category_id) === null) {
            return $this->fail('카테고리를 선택해 주세요.');
        }
        $slug    = make_slug($this->str('slug'), 60);
        $name_ko = $this->str('name_ko', 100);
        if ($slug === '' || $name_ko === '') {
            return $this->fail('식별자(영문)와 이름(국문)을 입력해 주세요.');
        }
        if ($this->isTaken(new InstallationSceneModel(), 'slug', $slug, $id)) {
            return $this->fail('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $row = [
            'category_id'       => $category_id,
            'slug'              => $slug,
            'name_ko'           => $name_ko,
            'name_en'           => $this->str('name_en', 100),
            'related_group_ids' => $this->strList('related_group_ids'),
            'sort_order'        => $this->num('sort_order'),
        ];
        // source_catalog_pages 는 화면에서 다루지 않으므로 수정 시 그대로 둔다.
        $model = new InstallationSceneModel();
        if ($id === null) {
            $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('installation-scenes', '유형을 저장했습니다.');
    }

    /** 한 화면에 같은 이름의 입력 칸이 여러 개라 입력값은 되돌려 주지 않는다 */
    private function fail(string $message)
    {
        return redirect()->to(site_url('admin/installation-scenes'))->with('errors', [$message]);
    }
}
