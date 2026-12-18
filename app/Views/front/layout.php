<?php
/**
 * 홈페이지 공통 레이아웃 (헤더·모바일 메뉴·푸터·SEO 메타)
 *
 * @var \App\Libraries\Site $s
 * @var string $title @var string $desc @var string|null $group @var string|null $current
 * @var string|null $ld @var string|null $ogImage @var bool|null $csrf
 */
$L       = $s->L;
$so      = $s->d['seo'][$s->path] ?? [];
$title   = str_replace("\n", ' ', ($so['title' . $s->sfx()] ?? '') ?: $title);
$desc    = str_replace("\n", ' ', ($so['desc' . $s->sfx()] ?? '') ?: $desc);
$ogImage = ($so['ogImage'] ?? '') ?: ($ogImage ?? 'images/brand/og.jpg');
$group   ??= '';
$current ??= '';
$nav     = $s->nav();
$logoAlt = 'GreenOne ' . $s->co['nameKo'];
$i18n    = ['close' => $s->t('common.close'), 'prev' => $s->t('common.prev'), 'next' => $s->t('common.next'), 'menu' => $s->t('nav.menu')];
// 푸터 메뉴 2열: 왼쪽 = 첫 메뉴 묶음(회사소개), 오른쪽 = 나머지
$colA = $nav && $nav[0][2] ? $nav[0][2] : [];
$colB = [];
foreach ($colA ? array_slice($nav, 1) : $nav as [$key, $href, $subs]) {
    $colB = array_merge($colB, $subs ?: [[$key, $href]]);
}
$flat = [];
for ($i = 0, $n = max(count($colA), count($colB)); $i < $n; $i++) {
    $flat = array_merge($flat, array_slice($colA, $i, 1), array_slice($colB, $i, 1));
}
?><!DOCTYPE html>
<html lang="<?= esc($L) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title) ?></title>
<meta name="description" content="<?= esc($desc) ?>">
<?php if (! empty($so['noindex']) || ! empty($noindex) || $s->preview): ?>
<meta name="robots" content="noindex">
<?php endif ?>
<link rel="canonical" href="<?= esc($s->abs()) ?>">
<link rel="alternate" hreflang="ko" href="<?= esc($s->abs('ko')) ?>">
<link rel="alternate" hreflang="en" href="<?= esc($s->abs('en')) ?>">
<link rel="alternate" hreflang="x-default" href="<?= esc($s->abs('ko')) ?>">
<meta property="og:url" content="<?= esc($s->abs()) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= esc($s->t('siteName')) ?>">
<meta property="og:title" content="<?= esc($title) ?>">
<meta property="og:description" content="<?= esc($desc) ?>">
<meta property="og:image" content="<?= esc($s->a($ogImage)) ?>">
<meta property="og:locale" content="<?= $L === 'ko' ? 'ko_KR' : 'en_US' ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0C361C">
<meta name="format-detection" content="telephone=no">
<?php if (! empty($csrf)): ?>
<meta name="csrf-header" content="<?= esc(config('Security')->headerName) ?>">
<meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
<?php endif ?>
<link rel="icon" href="<?= esc($s->a('favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="<?= esc($s->a('images/brand/favicon-48.png')) ?>">
<link rel="apple-touch-icon" href="<?= esc($s->a('images/brand/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;500;600;700&display=swap">
<link rel="stylesheet" href="<?= esc($s->a('css/site.css')) ?>?v=<?= $s::assetVersion() ?>">
<?= $ld ?? '' ?>
</head>
<body>
<?php if ($s->preview): ?><div class="preview-banner"><?= esc($s->t('common.previewBanner')) ?></div><?php endif ?>
<a class="skip" href="#main"><?= esc($s->t('nav.skip')) ?></a>
<header class="hd">
<div class="hd-in">
<a class="hd-logo" href="<?= esc($s->u('')) ?>" aria-label="<?= esc($s->t('siteName') . ' ' . $s->t('common.home')) ?>"><?= $s->img($s->a('images/brand/logo.png'), $logoAlt, 750, 140, '', false) ?></a>
<nav class="gnb" aria-label="<?= esc($s->t('nav.menu')) ?>"><ul><?php foreach ($nav as [$key, $href, $subs]): ?><li<?= $key === $group ? ' class="is-current"' : '' ?>><a href="<?= esc($s->u($href)) ?>"><?= esc($s->t('nav.' . $key)) ?></a><?php if ($subs): ?><ul class="sub"><?php foreach ($subs as [$k, $h]): ?><li><a href="<?= esc($s->u($h)) ?>"<?= $k === $current ? ' aria-current="page"' : '' ?>><?= esc($s->t('nav.' . $k)) ?></a></li><?php endforeach ?></ul><?php endif ?></li><?php endforeach ?></ul></nav>
<div class="hd-util"><div class="lang" role="group" aria-label="<?= esc($s->t('nav.langSwitch')) ?>"><a href="<?= esc($L === 'ko' ? $s->abs() : $s->other()) ?>" lang="ko" hreflang="ko"<?= $L === 'ko' ? ' class="on" aria-current="true"' : '' ?>>KR</a><a href="<?= esc($L === 'en' ? $s->abs() : $s->other()) ?>" lang="en" hreflang="en"<?= $L === 'en' ? ' class="on" aria-current="true"' : '' ?>>EN</a></div><a class="btn btn-solid btn-sm hd-cta" href="<?= esc($s->u('contact')) ?>"><?= esc($s->t('nav.cta')) ?></a>
<button type="button" class="burger" aria-controls="mnav" aria-expanded="false" aria-label="<?= esc($s->t('nav.menu')) ?>"><span></span><span></span></button></div>
</div>
</header>
<div class="mnav" id="mnav" hidden>
<nav aria-label="<?= esc($s->t('nav.menu')) ?>"><ul class="mnav-list"><?php foreach ($nav as [$key, $href, $subs]): ?><li><a href="<?= esc($s->u($href)) ?>"><?= esc($s->t('nav.' . $key)) ?></a><?php if ($subs): ?><div class="mnav-sub"><?php foreach ($subs as [$k, $h]): ?><a href="<?= esc($s->u($h)) ?>"><?= esc($s->t('nav.' . $k)) ?></a><?php endforeach ?></div><?php endif ?></li><?php endforeach ?></ul></nav>
<div class="mnav-foot"><a class="btn btn-solid" href="<?= esc($s->u('contact')) ?>"><?= esc($s->t('common.inquiry')) ?></a>
<p class="mnav-contact"><?= esc($s->t('common.tel')) ?> <a href="tel:<?= esc($s->telHref()) ?>"><?= esc($s->tel()) ?></a><br><?= esc($s->t('common.email')) ?> <a href="mailto:<?= esc($s->co['email']) ?>"><?= esc($s->co['email']) ?></a></p></div>
</div>
<main id="main">
<?= $this->renderSection('content') ?>
</main>
<footer class="ft">
<div class="wrap">
<div class="ft-top">
<div class="ft-brand"><a class="ft-logo" href="<?= esc($s->u('')) ?>"><?= $s->img($s->a('images/brand/logo.png'), $logoAlt, 750, 140) ?></a><p class="ft-tag"><?= esc($s->t('footer.tagline')) ?></p></div>
<dl class="ft-info">
<div><dt><?= esc($s->t('common.company')) ?></dt><dd><?= esc($s->ln($s->co, 'name')) ?></dd></div>
<div><dt><?= esc($s->t('common.ceo')) ?></dt><dd><?= esc($s->ln($s->co, 'ceo')) ?></dd></div>
<div><dt><?= esc($s->t('common.address')) ?></dt><dd><?= esc($s->address()) ?></dd></div>
<div><dt><?= esc($s->t('common.tel')) ?></dt><dd><a href="tel:<?= esc($s->telHref()) ?>"><?= esc($s->tel()) ?></a></dd></div>
<div><dt><?= esc($s->t('common.fax')) ?></dt><dd><?= esc($s->fax()) ?></dd></div>
<div><dt><?= esc($s->t('common.email')) ?></dt><dd><a href="mailto:<?= esc($s->co['email']) ?>"><?= esc($s->co['email']) ?></a></dd></div>
</dl>
<div><p class="ft-title"><?= esc($s->t('footer.menu')) ?></p><nav class="ft-menu" aria-label="<?= esc($s->t('footer.menu')) ?>"><?php foreach ($flat as [$k, $h]): ?><a href="<?= esc($s->u($h)) ?>"><?= esc($s->t('nav.' . $k)) ?></a><?php endforeach ?></nav>
<p class="ft-dl"><a class="arrow-link" href="<?= esc($s->a($s->catalog)) ?>" download><?= esc($s->t('common.catalog')) ?></a></p></div>
</div>
<div class="ft-bottom"><span><?= esc($s->t('footer.copyright', ['year' => date('Y')])) ?></span><span><?= esc($s->ln($s->co, 'business')) ?> · <?= esc($s->ln($s->co, 'registration')) ?></span></div>
</div>
</footer>
<script type="application/json" id="i18n"><?= str_replace('</', '<\/', json_encode($i18n, JSON_UNESCAPED_UNICODE)) ?></script>
<script src="<?= esc($s->a('js/site.js')) ?>?v=<?= $s::assetVersion() ?>" defer></script>
</body>
</html>
