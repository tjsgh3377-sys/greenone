<?php

namespace App\Controllers;

use App\Libraries\Site;
use App\Libraries\SiteData;

/**
 * 404 페이지 — 주소의 언어(/en/…)를 따라 국문/영문으로 표시한다.
 */
class Errors extends BaseController
{
    public function show404(?string $message = null)
    {
        $first = strtolower((string) ($this->request->getUri()->getSegment(1) ?: ''));
        $lang  = $first === 'en' ? 'en' : 'ko';
        try {
            $s = new Site(SiteData::load(), $lang, '');
        } catch (\Throwable $e) {
            $s = null; // DB 준비 전 등 — 최소 안내만
        }
        $this->response->setStatusCode(404);

        return view('front/not_found', ['s' => $s, 'lang' => $lang, 'title' => $s ? $s->t('notFound.title') : '', 'desc' => $s ? $s->t('notFound.lead') : '', 'noindex' => true]);
    }
}
