<?php
/** 대표이사 인사말 @var \App\Libraries\Site $s @var array $T @var array $trail */
$this->extend('front/layout');
$this->section('content');
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => '', 'trail' => $trail]) ?>
<?= view('front/partials/about_tabs', ['s' => $s, 'current' => 'greeting']) ?>
<section class="sec"><div class="wrap"><div class="greet">
<div class="greet-head"><p class="eyebrow"><?= esc($T['eyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($T['headline'] ?? '') ?></h2></div>
<div><div class="prose"><?php foreach ($s::lines($T['paragraphs'] ?? '') as $x): ?><p><?= esc($x) ?></p><?php endforeach ?></div><p class="greet-sign"><span><?= esc(($T['signCompany'] ?? '') . ' ' . ($T['signTitle'] ?? '')) ?></span><strong><?= esc($T['signName'] ?? '') ?></strong></p></div>
</div></div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
