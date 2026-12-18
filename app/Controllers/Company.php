<?php

namespace App\Controllers;

/**
 * 회사소개 (기업소개 · 인사말 · 경영이념 · 인증현황 · 오시는 길)
 */
class Company extends FrontController
{
    private function page(string $lang, string $path, string $section, string $view, bool $org = false)
    {
        $s     = $this->site($lang, $path);
        $T     = $s->tx($section);
        $trail = [[$s->t('common.home'), ''], [$s->t('nav.about'), 'about'], [$T['h1'] ?? '', $path]];
        $ld    = ($org ? $s->jsonld($s->orgLd()) : '') . $s->crumbLd($trail);

        return $this->render('company/' . $view, $s, [
            'T' => $T, 'trail' => $trail, 'title' => $T['title'] ?? '', 'desc' => $T['description'] ?? '',
            'group' => 'about', 'current' => $section, 'ld' => $ld,
        ]);
    }

    public function overview(string $lang)
    {
        return $this->page($lang, 'about', 'overview', 'overview', true);
    }

    public function greeting(string $lang)
    {
        return $this->page($lang, 'greeting', 'greeting', 'greeting');
    }

    public function philosophy(string $lang)
    {
        return $this->page($lang, 'philosophy', 'philosophy', 'philosophy');
    }

    public function certificates(string $lang)
    {
        return $this->page($lang, 'certificates', 'certificates', 'certificates');
    }

    public function location(string $lang)
    {
        return $this->page($lang, 'location', 'location', 'location', true);
    }
}
