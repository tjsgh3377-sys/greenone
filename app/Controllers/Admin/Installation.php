<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\InstallationModel;
use App\Models\InstallationSceneModel;
use App\Models\ProductGroupModel;
use RuntimeException;

/**
 * 설치사례 사진 관리 — 홈페이지 설치사례 페이지 · 제품 상세 하단 · 메인 갤러리에 쓰인다.
 */
class Installation extends AdminController
{
    public function index()
    {
        $category_id = (int) $this->request->getGet('category');
        $scene_id    = (int) $this->request->getGet('scene');
        $model       = new InstallationModel();
        if ($category_id > 0) {
            $model->where('category_id', $category_id);
        }
        if ($scene_id > 0) {
            $model->where('scene_id', $scene_id);
        }

        return $this->render('installation_list', [
            'title'       => '설치사례', 'active' => 'installations',
            'rows'        => $model->ordered()->paginate(30),
            'pager'       => $model->pager,
            'categories'  => (new CategoryModel())->ordered()->findAll(),
            'scenes'      => (new InstallationSceneModel())->ordered()->findAll(),
            'category_id' => $category_id,
            'scene_id'    => $scene_id,
        ]);
    }

    public function create()
    {
        return $this->render('installation_form', $this->formData(null) + ['title' => '설치사례 등록']);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new InstallationModel())->find($id) ?? $this->notFound();

        return $this->render('installation_form', $this->formData($row) + ['title' => '설치사례 수정']);
    }

    public function update(int $id)
    {
        $row = (new InstallationModel())->find($id) ?? $this->notFound();

        return $this->save($row);
    }

    public function delete(int $id)
    {
        (new InstallationModel())->find($id) ?? $this->notFound();
        (new InstallationModel())->delete($id);

        return $this->done('installations', '설치사례를 삭제했습니다.');
    }

    private function formData(?array $row): array
    {
        return [
            'active'     => 'installations',
            'row'        => $row,
            'categories' => (new CategoryModel())->ordered()->findAll(),
            'scenes'     => (new InstallationSceneModel())->ordered()->findAll(),
            'groups'     => (new ProductGroupModel())->select('id, slug, name_ko, category_id')->ordered()->findAll(),
            'default_category' => (int) $this->request->getGet('category'),
            'default_scene'    => (int) $this->request->getGet('scene'),
        ];
    }

    private function save(?array $old)
    {
        $id          = $old['id'] ?? null;
        $category_id = (int) $this->request->getPost('category_id');
        if ($category_id <= 0 || (new CategoryModel())->find($category_id) === null) {
            return $this->failBack('카테고리를 선택해 주세요.');
        }
        $scene_id = (int) $this->request->getPost('scene_id');
        if ($scene_id > 0 && (new InstallationSceneModel())->find($scene_id) === null) {
            return $this->failBack('설치 유형을 다시 선택해 주세요.');
        }
        $slug = make_slug($this->str('slug'), 60) ?: 'case-' . date('YmdHis');
        if ($this->isTaken(new InstallationModel(), 'slug', $slug, $id)) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $row = [
            'category_id'         => $category_id,
            'scene_id'            => $scene_id > 0 ? $scene_id : null,
            'slug'                => $slug,
            'alt_ko'              => $this->str('alt_ko', 255),
            'alt_en'              => $this->str('alt_en', 255),
            'title_ko'            => $this->str('title_ko', 200),
            'title_en'            => $this->str('title_en', 200),
            'desc_ko'             => $this->str('desc_ko'),
            'desc_en'             => $this->str('desc_en'),
            'region'              => $this->str('region', 100),
            'project'             => $this->str('project', 200),
            'client'              => $this->str('client', 100),
            'model'               => $this->str('model', 100),
            'work_date'           => $this->str('work_date', 20),
            'related_group_ids'   => $this->strList('related_group_ids'),
            'source_catalog_page' => $this->str('source_catalog_page', 20),
            'sort_order'          => $this->num('sort_order'),
            'published'           => $this->flag('published'),
        ];
        if ($this->hasFile('image')) {
            try {
                [$big, $thumb] = $this->uploader()->image($this->request->getFile('image'), 'installations', $slug, [['max' => 1800, 'q' => 84], ['max' => 720, 'q' => 80, 'sub' => 'thumb/']]);
            } catch (RuntimeException $e) {
                return $this->failBack($e->getMessage());
            }
            $row += [
                'image'       => $big['src'],
                'thumb'       => $thumb['src'],
                'w'           => $big['w'],
                'h'           => $big['h'],
                'orientation' => $big['h'] > $big['w'] * 1.05 ? 'portrait' : 'landscape',
            ];
        } elseif ($id === null) {
            return $this->failBack('사진을 선택해 주세요.');
        }

        // extra_data 는 화면에서 다루지 않으므로 수정 시 그대로 둔다.
        $model = new InstallationModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
            if (isset($row['image'])) { // 교체한 예전 파일 정리 (uploads/ 안의 파일만)
                $this->uploader()->remove($old['image']);
                $this->uploader()->remove($old['thumb']);
            }
        }

        return $this->done('installations/edit/' . $id);
    }
}
