<?php

namespace App\Controllers;

/**
 * 메인 페이지 · 언어 선택 · 예전 주소 이동
 */
class Home extends FrontController
{
    /** / → 브라우저 언어에 따라 /ko/ 또는 /en/ */
    public function root()
    {
        $accept = strtolower((string) $this->request->getHeaderLine('Accept-Language'));
        $lang   = ($accept === '' || str_starts_with($accept, 'ko')) ? 'ko' : 'en';

        return redirect()->to(site_url($lang . '/'));
    }

    public function index(string $lang)
    {
        $s  = $this->site($lang, '');
        $H  = $s->tx('home');
        $ld = $s->jsonld($s->orgLd())
            . $s->jsonld(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $s->t('siteName'), 'url' => $s->u(''), 'inLanguage' => $lang]);

        return $this->render('home', $s, ['title' => $H['title'] ?? '', 'desc' => $H['description'] ?? '', 'ld' => $ld]);
    }

    /** 예전 정적 사이트 주소(/ko/about.html, /ko/products/x.html, /ko/index.html) → 새 주소로 301 */
    public function legacy(string $lang, string $path)
    {
        $path = preg_replace('#(^|/)index$#', '', $path);
        $qs   = (string) $this->request->getUri()->getQuery();

        return redirect()->to(site_url($lang . '/' . $path) . ($qs !== '' ? '?' . $qs : ''), 301);
    }
}
