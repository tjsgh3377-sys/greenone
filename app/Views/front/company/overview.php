<?php
/** 기업소개 @var \App\Libraries\Site $s @var array $T @var array $trail */
$this->extend('front/layout');
$this->section('content');
$HP = $s->tx('home')['products'] ?? [];
$ov = $s->siteImage('overview');
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<?= view('front/partials/about_tabs', ['s' => $s, 'current' => 'overview']) ?>
<section class="sec"><div class="wrap">
<p class="statement"><?= esc($T['statement'] ?? '') ?></p>
<div class="ov-photo"><?= $s->img($s->a($ov['src']), $T['imageAlt'] ?? '', $ov['w'] ?? null, $ov['h'] ?? null) ?></div>
</div></section>
<section class="sec sec-ivory"><div class="wrap"><div class="ov-grid">
<div><p class="eyebrow">ABOUT GREENONE</p><h2 class="h2"><?= esc($s->ln($s->co, 'slogan')) ?></h2></div>
<div class="prose"><?php foreach ($s::lines($T['body'] ?? '') as $x): ?><p><?= esc($x) ?></p><?php endforeach ?></div>
</div></div></section>
<section class="sec"><div class="wrap"><div class="ov-grid">
<div><h2 class="block-title"><?= esc($T['businessTitle'] ?? '') ?></h2></div><div class="biz"><?php foreach ([['roadStud', 'road-stud'], ['lighting', 'lighting']] as [$k, $h]): ?><a href="<?= esc($s->u($h)) ?>"><span class="en"><?= esc($HP[$k]['en'] ?? '') ?></span><strong><?= esc($HP[$k]['name'] ?? '') ?></strong><span class="d"><?= esc($HP[$k]['desc'] ?? '') ?></span></a><?php endforeach ?></div></div>
<div class="ov-grid u-mt-section"><div><h2 class="block-title"><?= esc($T['factsTitle'] ?? '') ?></h2></div><div><?= view('front/partials/company_facts', ['s' => $s]) ?>
<p class="fine u-mt-20"><b><?= esc($T['certTitle'] ?? '') ?></b> — <?= esc(implode(' · ', array_map(fn ($c) => $s->ln($c, 'name'), $s->d['certificates']))) ?>. <a class="arrow-link u-ml-8" href="<?= esc($s->u('certificates')) ?>"><?= esc($s->t('nav.certificates')) ?></a></p></div></div>
</div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
