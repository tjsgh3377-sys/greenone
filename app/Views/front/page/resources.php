<?php
/**
 * 자료실 (대표 카탈로그 + 기타 파일)
 * @var \App\Libraries\Site $s @var array $T @var array $trail
 */
$this->extend('front/layout');
$this->section('content');
$sfx  = $s->sfx();
$prim = null;
foreach ($s->d['downloads'] as $d) {
    if ($d['primary']) {
        $prim = $d;
        break;
    }
}
$hi = ($s->co['site']['heroImage'] ?? null) ?: \App\Libraries\SiteData::PLACEHOLDER;
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<section class="sec sec-tight"><div class="wrap">
<?php if ($prim): ?><article class="res-card"><div class="res-cover"><?= $s->img($s->a(($hi['src900'] ?? '') ?: $hi['src']), $s->t('home.hero.imageAlt'), 900, 798) ?><div class="res-cover-logo"><?= $s->img($s->a('images/brand/logo.png'), 'GreenOne', 750, 140) ?></div></div>
<div class="res-body"><p class="eyebrow">PRODUCT CATALOG</p><h2><?= esc(($prim['title' . $sfx] ?? '') ?: ($T['catalogTitle'] ?? '')) ?></h2><p><?= esc(($prim['desc' . $sfx] ?? '') ?: ($T['catalogDesc'] ?? '')) ?></p><p class="res-meta"><?= esc(str_replace('{size}', format_bytes($prim['size']), $T['catalogMeta'] ?? '')) ?></p>
<a class="btn btn-solid btn-dl" href="<?= esc($s->a($prim['file'])) ?>" download><?= esc($T['download'] ?? '') ?></a></div></article><?php endif ?>
<div class="res-rows"><?php foreach ($s->d['downloads'] as $d): if ($d['primary']) { continue; } ?><div class="res-row"><h2 class="h3"><?= esc(($d['title' . $sfx] ?? '') ?: ($d['titleKo'] ?? '')) ?></h2><p><?= esc(implode(' · ', array_filter([$d['desc' . $sfx] ?? '', format_bytes($d['size']), $d['date'] ?? '']))) ?></p><a class="btn btn-line btn-sm btn-dl" href="<?= esc($s->a($d['file'])) ?>" download><?= esc($T['download'] ?? '') ?></a></div><?php endforeach ?>
<div class="res-row"><h2 class="h3"><?= esc($T['certTitle'] ?? '') ?></h2><p><?= esc($T['certDesc'] ?? '') ?></p><a class="btn btn-line btn-sm" href="<?= esc($s->u('certificates')) ?>"><?= esc($T['certCta'] ?? '') ?></a></div>
<div class="res-row"><h2 class="h3"><?= esc($T['requestTitle'] ?? '') ?></h2><p><?= esc($T['requestDesc'] ?? '') ?></p><a class="btn btn-line btn-sm" href="<?= esc($s->u('contact')) ?>"><?= esc($s->t('nav.contact')) ?></a></div>
</div></div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
