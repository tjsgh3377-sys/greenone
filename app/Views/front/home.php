<?php
/**
 * 메인 페이지
 * @var \App\Libraries\Site $s
 */
$this->extend('front/layout');
$this->section('content');

$H  = $s->tx('home');
$SE = $s->co['site']['homeSections'] ?? [];
$on = static fn (string $k) => $SE[$k] ?? true;
$hi = ($s->co['site']['heroImage'] ?? null) ?: ['src' => 'images/hero/bridge-night.webp', 'w' => 2000, 'h' => 1773];
$siteImg = function (string $key, string $alt) use ($s) {
    $im = $s->siteImage($key);

    return $s->img($s->a($im['src']), $alt, $im['w'] ?? null, $im['h'] ?? null);
};
?>
<section class="hero">
<div class="hero-text">
<p class="eyebrow"><?= esc($H['hero']['eyebrow'] ?? '') ?></p>
<h1><?php foreach ($s::lines($H['hero']['title'] ?? '') as $x): ?><span><?= esc($x) ?></span><?php endforeach ?></h1>
<p class="hero-desc"><?= esc($H['hero']['desc'] ?? '') ?></p>
<div class="btn-row"><a class="btn btn-light" href="<?= esc($s->u($s->productsHref)) ?>"><?= esc($H['hero']['cta1'] ?? '') ?></a><a class="btn btn-line-light" href="<?= esc($s->u('applications')) ?>"><?= esc($H['hero']['cta2'] ?? '') ?></a></div>
<p class="hero-foot"><b><?= esc($H['hero']['tag'] ?? '') ?></b><span><?= esc($H['hero']['sub'] ?? '') ?></span></p>
</div>
<div class="hero-media"><img src="<?= esc($s->a($hi['src'])) ?>"<?php if (! empty($hi['src900'])): ?> srcset="<?= esc($s->a($hi['src900'])) ?> 900w, <?= esc($s->a($hi['src'])) ?> <?= (int) ($hi['w'] ?? 2000) ?>w"<?php endif ?> sizes="100vw" alt="<?= esc($H['hero']['imageAlt'] ?? '') ?>" width="<?= esc((string) ($hi['w'] ?? '')) ?>" height="<?= esc((string) ($hi['h'] ?? '')) ?>" fetchpriority="high" decoding="async">
</div>
</section>
<?php if ($on('products')): ?>
<section class="sec"><div class="wrap">
<div class="sec-head"><div><p class="eyebrow"><?= esc($H['products']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['products']['title'] ?? '') ?></h2></div></div>
<div class="duo"><?php foreach ([['01', 'roadStud', 'road-stud', false], ['02', 'lighting', 'lighting', true]] as [$no, $key, $cid, $rev]):
    if (! isset($s->cat[$cid])) {
        continue;
    }
    $d = $H['products'][$key] ?? [];
    $href = $s->u($s->cat[$cid]['page']); ?><article class="duo-item<?= $rev ? ' rev' : '' ?>"><a class="duo-media" href="<?= esc($href) ?>" tabindex="-1" aria-hidden="true"><?= $siteImg($key, $d['alt'] ?? '') ?></a><div class="duo-body"><p class="duo-no" aria-hidden="true"><?= $no ?></p><p class="duo-en"><?= esc($d['en'] ?? '') ?></p><h3><?= esc($d['name'] ?? '') ?></h3><p><?= esc($d['desc'] ?? '') ?></p><ul class="duo-types"><?php foreach ($d['types'] ?? [] as $x): ?><li><?= esc($x) ?></li><?php endforeach ?></ul><a class="arrow-link" href="<?= esc($href) ?>"><?= esc($s->t('common.viewProducts')) ?></a></div></article><?php endforeach ?></div></div></section>
<?php endif ?>
<?php if ($on('tech')): ?>
<section class="sec tech"><div class="wrap"><div class="tech-grid">
<div class="tech-head"><p class="eyebrow"><?= esc($H['tech']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['tech']['title'] ?? '') ?></h2><p class="lead"><?= esc($H['tech']['lead'] ?? '') ?></p></div>
<ol class="tech-list"><?php foreach ($H['tech']['items'] ?? [] as $i => $x): ?><li><span class="num"><?= sprintf('%02d', $i + 1) ?></span><div><h3><?= esc($x['title'] ?? '') ?></h3><p><?= esc($x['desc'] ?? '') ?></p><p class="tech-scope"><b><?= esc($H['tech']['scopeLabel'] ?? '') ?></b><span><?= esc($x['scope'] ?? '') ?></span></p></div></li><?php endforeach ?></ol></div></div></section>
<?php endif ?>
<?php
$cards = '';
foreach ($H['collection']['items'] ?? [] as $it) {
    $g = $s->gmap[$it['group'] ?? ''] ?? null;
    if (! $g) {
        continue;
    }
    $im = $s::groupImage($g);
    $cards .= '<a class="pcard" href="' . esc($s->u(($it['href'] ?? '') ?: 'products/' . $g['id'])) . '"><div class="pcard-img">' . $s->img($s->a($im['src']), $it['label'] ?? '', $im['w'] ?? null, $im['h'] ?? null)
        . '</div><div class="pcard-body"><span class="pcard-cat">' . esc($s->ln($s->cat[$g['category']], 'name')) . '</span><h3>' . esc($it['label'] ?? '') . '</h3>'
        . '<p class="pcard-models">' . esc($H['collection']['repModel'] ?? '') . ' · ' . esc($g['models'][0]['model']) . '</p><p class="pcard-foot"><span>' . esc($s->t('common.more')) . '</span></p></div></a>';
}
?>
<?php if ($on('collection') && $cards !== ''): ?>
<section class="sec"><div class="wrap">
<div class="sec-head"><div><p class="eyebrow"><?= esc($H['collection']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['collection']['title'] ?? '') ?></h2></div></div>
<div class="pgrid"><?= $cards ?></div></div></section>
<?php endif ?>
<?php
$pos = ['m1', 'm2', 'm4', 'm5', 'm3', 'm6'];
$gal = array_slice(array_values(array_filter($H['gallery']['items'] ?? [], fn ($x) => isset($s->imap[$x['id'] ?? '']))), 0, 6);
?>
<?php if ($on('gallery') && $gal): ?>
<section class="sec sec-ivory"><div class="wrap">
<div class="sec-head"><div><p class="eyebrow"><?= esc($H['gallery']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['gallery']['title'] ?? '') ?></h2></div><p class="lead"><?= esc($H['gallery']['lead'] ?? '') ?></p></div>
<div class="mosaic"><?php foreach ($gal as $i => $it): ?><a class="mo <?= $pos[$i] ?>" href="<?= esc($s->u('applications')) ?>"><?= $s->instImg($it['id'], $it['label'] ?? '', ! in_array($pos[$i], ['m1', 'm6'], true)) ?><span class="mo-label"><?= esc($it['label'] ?? '') ?></span></a><?php endforeach ?></div><div class="sec-foot"><a class="arrow-link" href="<?= esc($s->u('applications')) ?>"><?= esc($H['gallery']['cta'] ?? '') ?></a></div></div></section>
<?php endif ?>
<?php if ($on('about')): ?>
<section class="sec"><div class="wrap"><div class="split">
<div class="split-media"><?= $siteImg('about', $H['about']['imageAlt'] ?? '') ?></div>
<div class="split-body"><p class="eyebrow"><?= esc($H['about']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['about']['title'] ?? '') ?></h2><?php foreach ($s::lines($H['about']['body'] ?? '') as $x): ?><p><?= esc($x) ?></p><?php endforeach ?><dl class="facts"><?php foreach ([['common.business', 'business'], ['common.ceo', 'ceo'], ['common.registration', 'registration']] as [$lab, $k]): ?><div><dt><?= esc($s->t($lab)) ?></dt><dd><?= esc($s->ln($s->co, $k)) ?></dd></div><?php endforeach ?></dl><a class="arrow-link" href="<?= esc($s->u('about')) ?>"><?= esc($H['about']['cta'] ?? '') ?></a></div>
</div></div></section>
<?php endif ?>
<?php if ($on('certs') && $s->d['certificates']): ?>
<section class="sec sec-ivory"><div class="wrap">
<div class="sec-head"><div><p class="eyebrow"><?= esc($H['certs']['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($H['certs']['title'] ?? '') ?></h2></div><p class="lead"><?= esc($H['certs']['lead'] ?? '') ?></p></div>
<div class="cert-strip"><?= view('front/partials/doc_cards', ['s' => $s, 'items' => $s->d['certificates'], 'lb' => 'cert', 'metaKeys' => $s::CERT_META, 'typeNames' => null]) ?></div><div class="sec-foot"><a class="arrow-link" href="<?= esc($s->u('certificates')) ?>"><?= esc($H['certs']['cta'] ?? '') ?></a></div></div></section>
<?php endif ?>
<?php if ($on('contact')): ?>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php endif ?>
<?php $this->endSection() ?>
