<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Uploader;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Model;

/**
 * 관리자 컨트롤러 공통
 *  - 화면: app/Views/admin/*.php (모두 admin/layout.php 공통 레이아웃 사용)
 *  - 저장 후: 목록/수정 화면으로 돌아가며 상단에 안내 메시지(flash) 표시
 */
abstract class AdminController extends BaseController
{
    /** 왼쪽 메뉴 [주소, 이름] */
    public const MENU = [
        ['dashboard', '대시보드'],
        ['product-groups', '제품 관리'],
        ['categories', '제품 카테고리'],
        ['installations', '설치사례'],
        ['installation-scenes', '설치사례 유형'],
        ['certificates', '인증서 · 지식재산권'],
        ['downloads', '자료실'],
        ['site-texts', '페이지 문구'],
        ['settings', '회사 정보 · 메인 설정'],
        ['navigation', '메뉴 관리'],
        ['seo-pages', '검색(SEO) 설정'],
        ['inquiries', '문의 내역'],
        ['admin-users', '관리자 계정'],
    ];

    protected function render(string $view, array $data = []): string
    {
        return view('admin/' . $view, $data + [
            'admin_name' => (string) session()->get('admin_name'),
            'menu'       => self::MENU,
            'active'     => $data['active'] ?? '',
        ]);
    }

    protected function uploader(): Uploader
    {
        return new Uploader();
    }

    protected function done(string $to, string $message = '저장했습니다.'): RedirectResponse
    {
        return redirect()->to(site_url('admin/' . $to))->with('success', $message);
    }

    protected function failBack(string|array $errors): RedirectResponse
    {
        return redirect()->back()->withInput()->with('errors', (array) $errors);
    }

    protected function notFound(): never
    {
        throw PageNotFoundException::forPageNotFound();
    }

    /** 체크박스 값 → 0/1 */
    protected function flag(string $name): int
    {
        return $this->request->getPost($name) ? 1 : 0;
    }

    /** 문자열 입력값 (앞뒤 공백 제거) */
    protected function str(string $name, int $max = 0): string
    {
        $v = trim((string) $this->request->getPost($name));

        return $max > 0 ? mb_substr($v, 0, $max) : $v;
    }

    /** 0 이상의 정수 입력값 (정렬 순서 등) */
    protected function num(string $name): int
    {
        return max(0, (int) $this->request->getPost($name));
    }

    /** 체크박스 목록 등 문자열 배열 입력 (빈 값·중복 제거, 순서 유지) */
    protected function strList(string $name): array
    {
        $out = [];
        foreach ((array) ($this->request->getPost($name) ?? []) as $v) {
            $v = is_string($v) ? trim($v) : '';
            if ($v !== '' && ! in_array($v, $out, true)) {
                $out[] = $v;
            }
        }

        return $out;
    }

    /**
     * 같은 값이 이미 있는지 (소프트 삭제한 항목 포함 — DB 고유 키와 충돌 방지).
     *
     * @param array<string,mixed> $where 추가 조건 (예: 같은 카테고리 안에서만)
     */
    protected function isTaken(Model $model, string $field, string $value, ?int $except_id = null, array $where = []): bool
    {
        $model->withDeleted()->where($field, $value);
        foreach ($where as $k => $v) {
            $model->where($k, $v);
        }
        if ($except_id !== null) {
            $model->where('id !=', $except_id);
        }

        return $model->countAllResults() > 0;
    }

    /** 업로드 파일이 실제로 선택됐는지 */
    protected function hasFile(string $name): bool
    {
        $f = $this->request->getFile($name);

        return $f !== null && $f->getError() !== UPLOAD_ERR_NO_FILE;
    }
}
