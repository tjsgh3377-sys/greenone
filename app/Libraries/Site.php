<?php

namespace App\Libraries;

/**
 * 홈페이지 화면 도우미 — 현재 언어·페이지 기준으로 문구, 주소, 이미지 태그, 메뉴, 구조화 데이터를 만든다.
 * 뷰(app/Views/front/*)에서 $s 로 사용한다. 출력하는 모든 문자열은 esc() 로 이스케이프한다.
 */
class Site
{
    public const POWER_SHORT = [
        'battery'  => ['배터리형', 'Battery'],
        'hybrid'   => ['하이브리드형', 'Hybrid'],
        'solar'    => ['태양광형', 'Solar'],
        'electric' => ['전기형', 'Mains-powered'],
    ];
    /** 인증서 카드에 표시할 부가 정보 [필드, 라벨 문구 키] */
    public const CERT_META = [['issuer', 'labelIssuer'], ['issueDate', 'labelIssueDate'], ['validUntil', 'labelValidUntil'], ['holder', 'labelHolder']];
    /** 지식재산권 카드에 표시할 부가 정보 */
    public const IP_META = [['regNo', 'labelRegNo'], ['appNo', 'labelAppNo'], ['regDate', 'labelRegDate'], ['appDate', 'labelAppDate'], ['owner', 'labelOwner']];

    public string $L;
    /** 현재 페이지 키 (예: '', 'about', 'products/lt-accent', 'road-stud') */
    public string $path;
    public array $d;
    public array $co;
    public array $pr;
    public array $groups;
    public array $gmap = [];
    public array $sub = [];
    public array $cat = [];
    public array $imap = [];
    public array $scene = [];
    public array $navIdx = [];
    public string $productsHref;
    public string $catalog;
    public bool $showNotes;
    public bool $preview;

    public function __construct(array $data, string $lang, string $path = '')
    {
        $this->d       = $data;
        $this->L       = $lang;
        $this->path    = trim($path, '/');
        $this->co      = $data['company'];
        $this->pr      = $data['products'];
        $this->groups  = $data['products']['groups'];
        $this->catalog = $data['catalog'];
        $this->preview = (bool) ($data['preview'] ?? false);
        $this->showNotes = (bool) ($this->co['site']['showVerificationNotes'] ?? true);
        foreach ($this->groups as $g) {
            $this->gmap[$g['id']] = $g;
        }
        foreach ($this->pr['subcategories'] as $s) {
            $this->sub[$s['id'] . '@' . $s['category']] = $s;
        }
        foreach ($this->pr['categories'] as $c) {
            $this->cat[$c['id']] = $c;
        }
        foreach ($data['installations']['items'] as $i) {
            $this->imap[$i['id']] = $i;
        }
        foreach ($data['installations']['scenes'] as $sc) {
            $this->scene[$sc['id']] = $sc;
        }
        foreach ($data['navigation'] as $it) {
            $this->navIdx[$it['id']] = $it;
            foreach ($it['children'] as $ch) {
                $this->navIdx[$ch['id']] = $ch;
            }
        }
        $this->productsHref = $this->pr['categories'][0]['page'] ?? 'index.html';
    }

    public function withPath(string $path): static
    {
        $c       = clone $this;
        $c->path = trim($path, '/');

        return $c;
    }

    // ───────────── 문구 ─────────────

    /** 문구 조회. 'nav.xxx' 는 메뉴 관리에서 정한 이름이 우선. {name} 치환 지원. 없는 키는 빈 문자열. */
    public function t(string $path, array $kw = []): mixed
    {
        if (str_starts_with($path, 'nav.') && isset($this->navIdx[substr($path, 4)])) {
            return $this->navLabel($this->navIdx[substr($path, 4)]);
        }
        $v = $this->d['texts'][$this->L] ?? [];
        foreach (explode('.', $path) as $k) {
            if (! is_array($v) || ! array_key_exists($k, $v)) {
                return '';
            }
            $v = $v[$k];
        }
        if ($kw && is_string($v)) {
            foreach ($kw as $k => $val) {
                $v = str_replace('{' . $k . '}', (string) $val, $v);
            }
        }

        return $v;
    }

    /** 한 섹션의 문구 묶음 (예: tx('home')['hero']) */
    public function tx(string $section): array
    {
        $v = $this->t($section);

        return is_array($v) ? $v : [];
    }

    /** nameKo / nameEn 형태 필드 선택 */
    public function ln(?array $obj, string $key): string
    {
        if (! $obj) {
            return '';
        }

        return (string) ($obj[$key . ($this->L === 'ko' ? 'Ko' : 'En')] ?? $obj[$key . 'Ko'] ?? '');
    }

    public function sfx(): string
    {
        return $this->L === 'ko' ? 'Ko' : 'En';
    }

    /** 여러 줄 문구: 배열이든 줄바꿈 문자열이든 줄 목록으로 */
    public static function lines(mixed $v): array
    {
        $arr = is_array($v) ? $v : explode("\n", (string) $v);

        return array_values(array_filter(array_map('strval', $arr), fn ($x) => trim($x) !== ''));
    }

    // ───────────── 주소 ─────────────

    /**
     * 같은 언어 안의 페이지 주소. 예전 정적 사이트 형식(about.html, products/x.html, index.html)도 받아 깔끔한 주소로 바꾼다.
     */
    public function u(string $page, ?string $lang = null): string
    {
        $lang ??= $this->L;
        if ($page === '' || $page === '#') {
            return base_url($lang . '/');
        }
        if (preg_match('#^(https?:)?//|^(mailto|tel):#i', $page)) {
            return $page;
        }
        $hash = '';
        if (($p = strpos($page, '#')) !== false) {
            $hash = substr($page, $p);
            $page = substr($page, 0, $p);
        }
        $query = '';
        if (($p = strpos($page, '?')) !== false) {
            $query = substr($page, $p);
            $page  = substr($page, 0, $p);
        }
        $page = preg_replace('#\.html$#', '', ltrim($page, '/'));
        $page = preg_replace('#(^|/)index$#', '', $page);
        if ($this->preview) { // 관리자 미리보기 중에는 링크를 따라가도 미리보기 유지
            $query .= ($query === '' ? '?' : '&') . 'preview=1';
        }

        return base_url($lang . '/' . $page) . $query . $hash;
    }

    /** public/ 기준 파일 주소 */
    public function a(string $asset): string
    {
        return base_url(ltrim($asset, '/'));
    }

    /** 다른 언어의 같은 페이지 */
    public function other(): string
    {
        return $this->u($this->path, $this->L === 'ko' ? 'en' : 'ko');
    }

    /** 절대 주소 (canonical·hreflang·sitemap) */
    public function abs(?string $lang = null, ?string $path = null): string
    {
        return $this->u($path ?? $this->path, $lang ?? $this->L);
    }

    // ───────────── 이미지 ─────────────

    public function img(string $src, mixed $alt, mixed $w = null, mixed $h = null, string $cls = '', bool $lazy = true, string $extra = ''): string
    {
        return '<img src="' . esc($src) . '" alt="' . esc(str_replace("\n", ' ', (string) $alt)) . '"'
            . ($w ? ' width="' . esc((string) $w) . '"' : '') . ($h ? ' height="' . esc((string) $h) . '"' : '')
            . ($cls !== '' ? ' class="' . esc($cls) . '"' : '') . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async"'
            . ($extra !== '' ? ' ' . $extra : '') . '>';
    }

    public function instImg(string $iid, ?string $alt = null, bool $thumb = false, bool $lazy = true): string
    {
        $it = $this->imap[$iid];

        return $this->img($this->a($thumb ? $it['thumb'] : $it['image']), $alt ?? $this->instAlt($it), $it['w'] ?? null, $it['h'] ?? null, '', $lazy);
    }

    public function siteImage(string $key): array
    {
        return $this->co['site']['homeImages'][$key] ?? SiteData::PLACEHOLDER;
    }

    // ───────────── 메뉴 ─────────────

    public function navLabel(array $x): string
    {
        if (! empty($x['categoryId']) && isset($this->cat[$x['categoryId']])) {
            return $this->ln($this->cat[$x['categoryId']], 'name');
        }

        return ($this->L === 'ko' ? $x['labelKo'] : $x['labelEn']) ?: ($x['labelKo'] ?: $x['id']);
    }

    public function navVisible(array $x): bool
    {
        if (empty($x['visible'])) {
            return false;
        }

        return empty($x['categoryId']) || isset($this->cat[$x['categoryId']]);
    }

    public function navHref(array $x): string
    {
        if (! empty($x['categoryId']) && isset($this->cat[$x['categoryId']])) {
            return $this->cat[$x['categoryId']]['page'];
        }
        if (! empty($x['href'])) {
            return $x['href'];
        }
        foreach ($x['children'] ?? [] as $k) {
            if ($this->navVisible($k)) {
                return $this->navHref($k);
            }
        }

        return 'index.html';
    }

    /** [ [key, href, [[key, href], …]], … ] */
    public function nav(): array
    {
        $out = [];
        foreach ($this->d['navigation'] as $it) {
            if (! $this->navVisible($it)) {
                continue;
            }
            $kids = [];
            foreach ($it['children'] as $k) {
                if ($this->navVisible($k)) {
                    $kids[] = [$k['id'], $this->navHref($k)];
                }
            }
            if ($it['children'] && ! $kids && empty($it['href'])) {
                continue;
            }
            $out[] = [$it['id'], $this->navHref($it), $kids];
        }

        return $out;
    }

    public function navKeyForCategory(string $cid): string
    {
        foreach ($this->navIdx as $x) {
            if (($x['categoryId'] ?? null) === $cid) {
                return $x['id'];
            }
        }

        return '';
    }

    // ───────────── 제품·설치사례 도우미 ─────────────

    public function specLabel(array $s): string
    {
        return ($s['label' . $this->sfx()] ?? '') ?: (($s['labelKo'] ?? '') ?: ((string) ($this->t('spec.' . ($s['key'] ?? '')) ?: ($s['key'] ?? ''))));
    }

    public function sceneName(array $it): string
    {
        return isset($this->scene[$it['scene'] ?? '']) ? $this->ln($this->scene[$it['scene']], 'name') : '';
    }

    public function instAlt(array $it): string
    {
        return ($it['alt' . $this->sfx()] ?? '') ?: (($it['title' . $this->sfx()] ?? '') ?: (($it['altKo'] ?? '') ?: $this->sceneName($it)));
    }

    public function catPage(array $it): string
    {
        return $this->cat[$it['category'] ?? '']['page'] ?? 'applications.html';
    }

    public function subName(array $g): string
    {
        $s = $this->sub[$g['subcategory'] . '@' . $g['category']] ?? null;

        return $s ? $this->ln($s, 'name') : '';
    }

    public function powerShort(string $k): string
    {
        return self::POWER_SHORT[$k][$this->L === 'ko' ? 0 : 1] ?? '';
    }

    public function powerLabel(array $g): string
    {
        return implode(' · ', array_filter(array_map(fn ($x) => $this->powerShort($x), $g['powerTypes'])));
    }

    public static function groupImage(array $g): array
    {
        return $g['models'][0]['images'][0];
    }

    public function colorText(array $m, array $g): string
    {
        if ($m['ledColors']) {
            return implode(' / ', array_map(fn ($c) => $this->pr['ledColorNames'][$c][$this->L] ?? $c, $m['ledColors']));
        }

        return $g['ledColorsCatalog'] ? implode(' / ', $g['ledColorsCatalog']) : '';
    }

    public function powerText(array $m): string
    {
        return (string) ($this->pr['powerTypes'][$m['powerType']][$this->L] ?? '');
    }

    public function specValue(array $m, string $key): string
    {
        foreach ($m['specifications'] as $s) {
            if (($s['key'] ?? '') === $key) {
                return (string) $s[$this->L];
            }
        }

        return '';
    }

    /** 모델 선택 버튼의 보조 라벨 — 모델 간 차이(타입·색상·소비전력)를 짧게 */
    public function variantLabel(array $m, array $g): string
    {
        $parts = [];
        if (count($g['powerTypes']) > 1) {
            $parts[] = $this->powerShort($m['powerType']) ?: (string) ($this->pr['powerTypes']['unconfirmed'][$this->L] ?? '');
        }
        $colorSets = array_unique(array_map(fn ($x) => implode(',', $x['ledColors']), $g['models']));
        if ($m['ledColors'] && count($colorSets) > 1) {
            $parts[] = implode(' / ', array_map(fn ($c) => $this->pr['ledColorNames'][$c][$this->L] ?? $c, $m['ledColors']));
        }
        $pc = $this->specValue($m, 'powerConsumption');
        if ($pc !== '' && count(array_unique(array_map(fn ($x) => $this->specValue($x, 'powerConsumption'), $g['models']))) > 1) {
            $parts[] = $pc;
        }
        if (! $parts) {
            $parts[] = $this->ln($m, 'name');
        }

        return implode(' · ', $parts);
    }

    public function groupsOf(string $cid): array
    {
        return array_values(array_filter($this->groups, fn ($g) => $g['category'] === $cid));
    }

    // ───────────── 회사 정보 ─────────────

    public function tel(): string
    {
        return $this->L === 'ko' ? $this->co['tel'] : $this->co['telIntl'];
    }

    public function fax(): string
    {
        return $this->L === 'ko' ? $this->co['fax'] : $this->co['faxIntl'];
    }

    public function telHref(): string
    {
        return str_replace('-', '', $this->co['telIntl']);
    }

    public function address(): string
    {
        return $this->L === 'ko'
            ? '(' . $this->co['postalCode'] . ') ' . $this->co['addressKo']
            : $this->co['addressEn'] . ' (' . $this->co['postalCode'] . ')';
    }

    // ───────────── 구조화 데이터 ─────────────

    public function jsonld(array $obj): string
    {
        return '<script type="application/ld+json">' . str_replace('</', '<\/', json_encode($obj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</script>';
    }

    public function orgLd(): array
    {
        $ko = $this->L === 'ko';

        return [
            '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $this->ln($this->co, 'name'),
            'alternateName' => [$this->co['nameKo'], $this->co['nameEn'], 'GreenOne', '그린원'],
            'description' => $this->ln($this->co, 'business'), 'slogan' => $this->ln($this->co, 'slogan'), 'telephone' => $this->co['telIntl'],
            'faxNumber' => $this->co['faxIntl'], 'email' => $this->co['email'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $ko ? '율마로 27, 나동 2층' : '2F, Building Na, 27 Yulma-ro, Daegot-myeon',
                'addressLocality' => $ko ? '김포시' : 'Gimpo-si', 'addressRegion' => $ko ? '경기도' : 'Gyeonggi-do', 'postalCode' => $this->co['postalCode'], 'addressCountry' => 'KR'],
            'founder' => ['@type' => 'Person', 'name' => $this->ln($this->co, 'ceo'), 'jobTitle' => 'CEO'],
            'url' => $this->u(''), 'logo' => $this->a('images/brand/logo.png'),
        ];
    }

    /** @param array $trail [[이름, 페이지], …] */
    public function crumbLd(array $trail): string
    {
        $items = [];
        foreach ($trail as $i => [$n, $h]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $n, 'item' => $this->u($h)];
        }

        return $this->jsonld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items]);
    }

    /** CSS/JS 캐시 무효화용 버전 (파일 내용 해시, 줄바꿈 차이 무시) */
    public static function assetVersion(): string
    {
        static $ver = null;
        if ($ver === null) {
            $h = '';
            foreach (['css/site.css', 'js/site.js'] as $f) {
                $h .= is_file(FCPATH . $f) ? str_replace("\r\n", "\n", (string) file_get_contents(FCPATH . $f)) : '';
            }
            $ver = substr(md5($h), 0, 10);
        }

        return $ver;
    }
}
