<?php

namespace App\Controllers;

/**
 * 설치사례 · 자료실 · 문의하기
 */
class Page extends FrontController
{
    private function page(string $lang, string $path, string $view, string $group, array $extra = [], bool $org = false)
    {
        $s     = $this->site($lang, $path);
        $T     = $s->tx($path);
        $trail = [[$s->t('common.home'), ''], [$T['h1'] ?? '', $path]];

        return $this->render('page/' . $view, $s, $extra + [
            'T' => $T, 'trail' => $trail, 'title' => $T['title'] ?? '', 'desc' => $T['description'] ?? '', 'group' => $group,
            'ld' => ($org ? $s->jsonld($s->orgLd()) : '') . $s->crumbLd($trail),
        ]);
    }

    public function applications(string $lang)
    {
        $s = $this->site($lang, 'applications');
        $n = count($s->d['installations']['items']);

        return $this->page($lang, 'applications', 'applications', 'applications', ['desc' => str_replace('{n}', (string) $n, (string) $s->t('applications.description'))]);
    }

    public function resources(string $lang)
    {
        return $this->page($lang, 'resources', 'resources', 'resources');
    }

    public function contact(string $lang)
    {
        return $this->page($lang, 'contact', 'contact', 'contact', ['csrf' => true], true);
    }
}
