<?php
/** 인증현황 · 지식재산권 @var \App\Libraries\Site $s @var array $T @var array $trail */
$this->extend('front/layout');
$this->section('content');
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<?= view('front/partials/about_tabs', ['s' => $s, 'current' => 'certificates']) ?>
<section class="sec"><div class="wrap"><div class="cert-grid"><?= view('front/partials/doc_cards', ['s' => $s, 'items' => $s->d['certificates'], 'lb' => 'cert', 'metaKeys' => $s::CERT_META, 'typeNames' => null]) ?></div>
<p class="fine u-note-gap"><?= esc($T['note'] ?? '') ?></p></div></section>
<?php if ($s->d['ips']): ?>
<section class="sec sec-ivory"><div class="wrap"><div class="sec-head"><div><p class="eyebrow"><?= esc($T['ipEyebrow'] ?? '') ?></p><h2 class="h2"><?= esc($T['ipTitle'] ?? '') ?></h2></div><p class="lead"><?= esc($T['ipLead'] ?? '') ?></p></div>
<div class="cert-grid"><?= view('front/partials/doc_cards', ['s' => $s, 'items' => $s->d['ips'], 'lb' => 'ip', 'metaKeys' => $s::IP_META, 'typeNames' => $T['ipTypes'] ?? []]) ?></div></div></section>
<?php endif ?>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
