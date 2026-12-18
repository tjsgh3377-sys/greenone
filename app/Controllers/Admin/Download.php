<?php

namespace App\Controllers\Admin;

use App\Models\DownloadModel;
use RuntimeException;

/**
 * 자료실 파일 관리 (PDF). 대표 카탈로그(is_primary)는 홈페이지 전체의 카탈로그 다운로드 버튼에 연결된다.
 */
class Download extends AdminController
{
    public function index()
    {
        return $this->render('download_list', [
            'title' => '자료실', 'active' => 'downloads',
            'rows'  => (new DownloadModel())->ordered()->findAll(),
        ]);
    }

    public function create()
    {
        return $this->render('download_form', ['title' => '자료 등록', 'active' => 'downloads', 'row' => null]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        $row = (new DownloadModel())->find($id) ?? $this->notFound();

        return $this->render('download_form', ['title' => '자료 수정', 'active' => 'downloads', 'row' => $row]);
    }

    public function update(int $id)
    {
        (new DownloadModel())->find($id) ?? $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        (new DownloadModel())->delete($id);

        return $this->done('downloads', '삭제했습니다.');
    }

    private function save(?int $id)
    {
        $model = new DownloadModel();
        $slug  = make_slug($this->str('slug')) ?: 'file-' . date('YmdHis');
        $dup   = $model->withDeleted()->where('slug', $slug);
        if ($id !== null) {
            $dup->where('id !=', $id);
        }
        if ($dup->countAllResults() > 0) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $row = [
            'slug'       => $slug,
            'title_ko'   => $this->str('title_ko', 200),
            'title_en'   => $this->str('title_en', 200),
            'desc_ko'    => $this->str('desc_ko'),
            'desc_en'    => $this->str('desc_en'),
            'file_date'  => $this->str('file_date', 20),
            'is_primary' => $this->flag('is_primary'),
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'published'  => $this->flag('published'),
        ];
        if ($row['title_ko'] === '') {
            return $this->failBack('국문 제목을 입력해 주세요.');
        }
        if ($this->hasFile('file')) {
            try {
                $up = $this->uploader()->pdf($this->request->getFile('file'), 'docs', $slug);
            } catch (RuntimeException $e) {
                return $this->failBack($e->getMessage());
            }
            $row['file_path'] = $up['path'];
            $row['file_size'] = $up['size'];
            $row['file_date'] = $row['file_date'] ?: date('Y-m-d');
        } elseif ($id === null) {
            return $this->failBack('PDF 파일을 선택해 주세요.');
        }

        // 대표 카탈로그는 하나만
        if ($row['is_primary']) {
            $model->where('is_primary', 1)->set('is_primary', 0)->update();
        }
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
        }

        return $this->done('downloads/edit/' . $id);
    }
}
