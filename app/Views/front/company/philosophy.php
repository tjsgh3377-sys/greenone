<?php
/** 경영이념 @var \App\Libraries\Site $s @var array $T @var array $trail */
$this->extend('front/layout');
$this->section('content');
[$a, $b] = $s->L === 'ko' ? ['ko', 'en'] : ['en', 'ko'];
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<?= view('front/partials/about_tabs', ['s' => $s, 'current' => 'philosophy']) ?>
<section class="sec"><div class="wrap"><p class="statement"><?= esc($T['statement'] ?? '') ?></p>
<ol class="phil-list u-mt-list"><?php foreach ($T['items'] ?? [] as $i => $x): ?><li><span class="num"><?= sprintf('%02d', $i + 1) ?></span><strong><?= esc($x[$a] ?? '') ?></strong><em lang="<?= $b ?>"><?= esc($x[$b] ?? '') ?></em></li><?php endforeach ?></ol></div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
