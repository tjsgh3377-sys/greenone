<?php

namespace App\Controllers\Admin;

use App\Models\CertificateModel;
use RuntimeException;

/**
 * 인증서(kind = cert) · 지식재산권(kind = ip) 관리 — 홈페이지 [인증현황] 페이지.
 */
class Certificate extends AdminController
{
    public const KINDS = ['cert' => '인증서', 'ip' => '지식재산권'];

    /** 지식재산권 종류 */
    public const IP_TYPES = ['patent' => '특허', 'utility' => '실용신안', 'design' => '디자인', 'trademark' => '상표', 'other' => '기타'];

    public function index()
    {
        $kind = $this->kind((string) $this->request->getGet('kind'));

        return $this->render('certificate_list', [
            'title' => self::KINDS[$kind], 'active' => 'certificates', 'kind' => $kind,
            'rows'  => (new CertificateModel())->where('kind', $kind)->ordered()->findAll(),
        ]);
    }

    public function create()
    {
        $kind = $this->kind((string) $this->request->getGet('kind'));

        return $this->render('certificate_form', ['title' => self::KINDS[$kind] . ' 등록', 'active' => 'certificates', 'row' => null, 'kind' => $kind]);
    }

    public function store()
    {
        return $this->save(null, $this->kind((string) $this->request->getPost('kind')));
    }

    public function edit(int $id)
    {
        $row  = (new CertificateModel())->find($id) ?? $this->notFound();
        $kind = $this->kind($row['kind']);

        return $this->render('certificate_form', ['title' => self::KINDS[$kind] . ' 수정', 'active' => 'certificates', 'row' => $row, 'kind' => $kind]);
    }

    public function update(int $id)
    {
        $row = (new CertificateModel())->find($id) ?? $this->notFound();

        return $this->save($row, $this->kind($row['kind']));
    }

    public function delete(int $id)
    {
        $row = (new CertificateModel())->find($id) ?? $this->notFound();
        (new CertificateModel())->delete($id);

        return $this->done('certificates?kind=' . $this->kind($row['kind']), '삭제했습니다.');
    }

    private function kind(string $kind): string
    {
        return isset(self::KINDS[$kind]) ? $kind : 'cert';
    }

    private function save(?array $old, string $kind)
    {
        $id      = $old['id'] ?? null;
        $name_ko = $this->str('name_ko', 200);
        if ($name_ko === '') {
            return $this->failBack('이름(국문)을 입력해 주세요.');
        }
        $slug = make_slug($this->str('slug'), 80) ?: $kind . '-' . date('YmdHis');
        if ($this->isTaken(new CertificateModel(), 'slug', $slug, $id)) {
            return $this->failBack('이미 사용 중인 식별자입니다(삭제한 항목 포함): ' . $slug);
        }
        $type = (string) $this->request->getPost('doc_type');
        $row  = [
            'kind'       => $kind,
            'doc_type'   => $kind === 'ip' ? (isset(self::IP_TYPES[$type]) ? $type : 'patent') : 'certificate',
            'slug'       => $slug,
            'name_ko'    => $name_ko,
            'name_en'    => $this->str('name_en', 200),
            'desc_ko'    => $this->str('desc_ko'),
            'desc_en'    => $this->str('desc_en'),
            'sort_order' => $this->num('sort_order'),
            'published'  => $this->flag('published'),
        ];
        if ($kind === 'cert') {
            $row += [
                'issuer'      => $this->str('issuer', 100),
                'issue_date'  => $this->str('issue_date', 20),
                'valid_until' => $this->str('valid_until', 20),
                'holder'      => $this->str('holder', 100),
            ];
        } else {
            $row += [
                'app_no'   => $this->str('app_no', 50),
                'reg_no'   => $this->str('reg_no', 50),
                'app_date' => $this->str('app_date', 20),
                'reg_date' => $this->str('reg_date', 20),
                'owner'    => $this->str('owner', 100),
            ];
        }
        if ($this->hasFile('image')) {
            try {
                $up = $this->uploader()->image($this->request->getFile('image'), $kind === 'ip' ? 'intellectual-properties' : 'certificates', $slug, [['max' => 1400, 'q' => 88]])[0];
            } catch (RuntimeException $e) {
                return $this->failBack($e->getMessage());
            }
            $row += ['image' => $up['src'], 'w' => $up['w'], 'h' => $up['h']];
            if ($old !== null) {
                $row['image_version'] = (int) $old['image_version'] + 1; // 브라우저 캐시 갱신용
            }
        } elseif ($id === null) {
            return $this->failBack('이미지를 선택해 주세요.');
        }

        $model = new CertificateModel();
        if ($id === null) {
            $id = (int) $model->insert($row);
        } else {
            $model->update($id, $row);
            if (isset($row['image'])) {
                $this->uploader()->remove($old['image']);
            }
        }

        return $this->done('certificates/edit/' . $id);
    }
}
