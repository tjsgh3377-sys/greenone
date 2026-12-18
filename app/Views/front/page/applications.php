<?php
/**
 * 설치사례 (카테고리·유형 필터, 확대 보기)
 * @var \App\Libraries\Site $s @var array $T @var array $trail
 */
$this->extend('front/layout');
$this->section('content');
$items = $s->d['installations']['items'];
$used  = array_flip(array_column($items, 'scene'));
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<section class="sec sec-tight"><div class="wrap" data-ap>
<div class="ap-bar"><div class="ap-cats" role="group" aria-label="<?= esc($T['h1'] ?? '') ?>"><button type="button" class="ap-cat" data-cat-btn="" aria-pressed="true"><?= esc($s->t('common.all')) ?><span class="num"><?= count($items) ?></span></button><?php foreach ($s->pr['categories'] as $c): ?><button type="button" class="ap-cat" data-cat-btn="<?= esc($c['id']) ?>" aria-pressed="false"><?= esc($s->ln($c, 'name')) ?><span class="num"><?= count(array_filter($items, fn ($i) => $i['category'] === $c['id'])) ?></span></button><?php endforeach ?></div>
<div class="tb-row" data-scene-row hidden><span class="tb-label"><?= esc($T['scene'] ?? '') ?></span><div class="chips"><button type="button" class="chip" data-scene-btn="" aria-pressed="true"><?= esc($s->t('common.all')) ?></button><?php foreach ($s->d['installations']['scenes'] as $sc): if (! isset($used[$sc['id']])) { continue; }
    $nm = $s->ln($sc, 'name'); ?><button type="button" class="chip" data-scene-btn="<?= esc($sc['id']) ?>" data-cat="<?= esc($sc['category']) ?>" aria-pressed="false" hidden><?= esc($sc['id'] === 'others' ? explode(' (', $nm)[0] : $nm) ?></button><?php endforeach ?></div></div></div>
<div class="masonry"><?php foreach ($items as $it):
    $sname = $s->sceneName($it);
    $short = ($it['scene'] ?? '') === 'others' ? explode(' (', $sname)[0] : $sname;
    $rel   = array_values(array_filter($it['relatedGroupIds'], fn ($x) => isset($s->gmap[$x])));
    $link  = ($it['category'] === 'road-stud' || ! $rel) ? $s->u($s->catPage($it)) : $s->u('products/' . $rel[0]);
    $title = $it['title' . $s->sfx()] ?? '';
    $pageT = $it['sourceCatalogPage'] !== '' ? $s->t('common.catalogPage', ['p' => $it['sourceCatalogPage']]) : '';
    $cap   = implode(' · ', array_filter([$title ?: $sname, $pageT]));
    $desc  = $it['desc' . $s->sfx()] ?? '';
    $info  = implode(' · ', array_filter([$it['region'] ?? '', $it['project'] ?? '', $it['date'] ?? '', $it['client'] ?? '', $it['model'] ?? '']));
    ?><figure class="ap" data-fig data-cat="<?= esc($it['category']) ?>" data-scene="<?= esc($it['scene'] ?? '') ?>"><a href="<?= esc($s->a($it['image'])) ?>" data-lb="ap" data-cap="<?= esc($cap) ?>" data-alt="<?= esc($s->instAlt($it)) ?>" data-link="<?= esc($link) ?>" data-link-text="<?= esc($T['viewProduct'] ?? '') ?>"><?= $s->instImg($it['id'], null, true) ?></a><figcaption><b><?= esc($title ?: $short) ?></b><span><?= esc($pageT) ?></span></figcaption><?php foreach ([$desc, $info] as $x): if ($x !== ''): ?><p class="ap-desc"><?= esc($x) ?></p><?php endif; endforeach ?></figure><?php endforeach ?></div>
<p class="fine u-mt-32"><?= esc($T['note'] ?? '') ?></p>
</div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
