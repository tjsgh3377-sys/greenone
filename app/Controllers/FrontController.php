<?php

namespace App\Controllers;

use App\Libraries\Site;
use App\Libraries\SiteData;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * 홈페이지(국문/영문) 컨트롤러 공통.
 * ?preview=1 은 로그인한 관리자에게만 비공개 항목까지 보여 준다(관리자 미리보기). 일반 방문자는 세션을 만들지 않는다.
 */
abstract class FrontController extends BaseController
{
    protected function site(string $lang, string $path = ''): Site
    {
        $preview = $this->request->getGet('preview') !== null && session()->get('admin_id');
        if ($preview) {
            $this->response->noCache();
        }

        return new Site(SiteData::load((bool) $preview), $lang, $path);
    }

    /**
     * @param array $vars title, desc, group(상단 메뉴), current(하위 메뉴), ld(구조화 데이터), ogImage 등
     */
    protected function render(string $view, Site $s, array $vars = []): string
    {
        return view('front/' . $view, ['s' => $s] + $vars);
    }

    protected function notFound(): never
    {
        throw PageNotFoundException::forPageNotFound();
    }
}
