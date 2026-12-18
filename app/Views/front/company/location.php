<?php
/** 오시는 길 @var \App\Libraries\Site $s @var array $T @var array $trail */
$this->extend('front/layout');
$this->section('content');
$co      = $s->co;
$q       = rawurlencode(explode(',', $co['addressKo'])[0]);
$addr    = $s->L === 'ko' ? $co['addressKo'] : $co['addressEn'];
$addrSub = $s->L === 'ko' ? '(' . $co['postalCode'] . ') ' . $co['nameKo'] : $co['postalCode'] . ' · ' . $co['addressKo'];
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<?= view('front/partials/about_tabs', ['s' => $s, 'current' => 'location']) ?>
<section class="sec"><div class="wrap"><div class="loc-grid">
<div><p class="eyebrow"><?= esc($s->t('common.address')) ?></p><p class="loc-addr u-mt-24"><?= esc($addr) ?><small><?= esc($addrSub) ?></small></p>
<div class="u-mt-40"><?= view('front/partials/company_facts', ['s' => $s]) ?></div></div>
<aside class="loc-map"><h2 class="h3"><?= esc($T['mapTitle'] ?? '') ?></h2><p class="fine"><?= esc($T['mapNote'] ?? '') ?></p>
<a class="btn btn-solid" href="https://map.naver.com/p/search/<?= $q ?>" target="_blank" rel="noopener"><?= esc($T['naver'] ?? '') ?></a>
<a class="btn btn-line" href="https://map.kakao.com/?q=<?= $q ?>" target="_blank" rel="noopener"><?= esc($T['kakao'] ?? '') ?></a>
<a class="btn btn-line" href="https://www.google.com/maps/search/?api=1&amp;query=<?= $q ?>" target="_blank" rel="noopener"><?= esc($T['google'] ?? '') ?></a>
<button type="button" class="btn btn-line btn-plain" data-copy="<?= esc($addr) ?>" data-done="<?= esc($T['copied'] ?? '') ?>"><?= esc($T['copy'] ?? '') ?></button></aside>
</div></div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
