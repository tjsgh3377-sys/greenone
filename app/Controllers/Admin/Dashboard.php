<?php

namespace App\Controllers\Admin;

use App\Models\CertificateModel;
use App\Models\InquiryModel;
use App\Models\InstallationModel;
use App\Models\ProductGroupModel;
use App\Models\ProductModel;

/**
 * 대시보드 — 콘텐츠 수량, 새 문의
 */
class Dashboard extends AdminController
{
    public function index()
    {
        $inquiries = new InquiryModel();

        return $this->render('dashboard', [
            'title'  => '대시보드',
            'active' => 'dashboard',
            'counts' => [
                ['제품군', (new ProductGroupModel())->countAllResults(), 'product-groups'],
                ['제품 모델', (new ProductModel())->countAllResults(), 'product-groups'],
                ['설치사례 사진', (new InstallationModel())->countAllResults(), 'installations'],
                ['인증서 · 지식재산권', (new CertificateModel())->countAllResults(), 'certificates'],
                ['새 문의', (new InquiryModel())->where('status', 'new')->countAllResults(), 'inquiries'],
            ],
            'recent' => $inquiries->orderBy('id', 'DESC')->findAll(5),
        ]);
    }
}
