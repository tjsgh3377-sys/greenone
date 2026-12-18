<?php

namespace App\Controllers;

use App\Libraries\Site;
use App\Libraries\SiteData;

/**
 * sitemap.xml · robots.txt (DB 내용 기준으로 자동 생성)
 */
class Seo extends BaseController
{
    public function sitemap()
    {
        $data  = SiteData::load();
        $s     = new Site($data, 'ko');
        $paths = ['', 'about', 'greeting', 'philosophy', 'certificates', 'location'];
        foreach ($s->pr['categories'] as $c) {
            $paths[] = $c['id'];
        }
        foreach ($s->pr['categories'] as $c) {
            foreach ($s->groupsOf($c['id']) as $g) {
                $paths[] = 'products/' . $g['id'];
            }
        }
        array_push($paths, 'applications', 'resources', 'contact');
        $today = date('Y-m-d');
        $xml   = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach (['ko', 'en'] as $lang) {
            foreach ($paths as $p) {
                if (! empty($data['seo'][$p]['noindex'])) {
                    continue;
                }
                $alt = '';
                foreach (['ko', 'en'] as $x) {
                    $alt .= '<xhtml:link rel="alternate" hreflang="' . $x . '" href="' . esc($s->u($p, $x)) . '"/>';
                }
                $xml .= '<url><loc>' . esc($s->u($p, $lang)) . '</loc><lastmod>' . $today . '</lastmod>' . $alt . "</url>\n";
            }
        }
        $xml .= "</urlset>\n";

        return $this->response->setContentType('application/xml')->setBody($xml);
    }

    public function robots()
    {
        $body = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\nSitemap: " . base_url('sitemap.xml') . "\n";

        return $this->response->setContentType('text/plain')->setBody($body);
    }
}
