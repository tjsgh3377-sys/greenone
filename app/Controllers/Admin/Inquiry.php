<?php

namespace App\Controllers\Admin;

use App\Models\InquiryModel;

/**
 * 홈페이지 문의 내역 (조회 · 처리 상태 · 메모 · 삭제)
 */
class Inquiry extends AdminController
{
    public const STATUS = ['new' => '새 문의', 'progress' => '처리 중', 'done' => '답변 완료'];

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $model  = new InquiryModel();
        if (isset(self::STATUS[$status])) {
            $model->where('status', $status);
        }

        return $this->render('inquiry_list', [
            'title' => '문의 내역', 'active' => 'inquiries', 'status' => $status,
            'rows'  => $model->orderBy('id', 'DESC')->paginate(20),
            'pager' => $model->pager,
        ]);
    }

    public function show(int $id)
    {
        $row = (new InquiryModel())->find($id) ?? $this->notFound();

        return $this->render('inquiry_show', ['title' => '문의 상세', 'active' => 'inquiries', 'row' => $row]);
    }

    public function update(int $id)
    {
        $model = new InquiryModel();
        $model->find($id) ?? $this->notFound();
        $status = (string) $this->request->getPost('status');
        $model->update($id, ['status' => isset(self::STATUS[$status]) ? $status : 'new', 'memo' => $this->str('memo', 5000)]);

        return $this->done('inquiries/show/' . $id, '처리 상태를 저장했습니다.');
    }

    public function delete(int $id)
    {
        (new InquiryModel())->delete($id);

        return $this->done('inquiries', '문의를 삭제했습니다.');
    }
}
