<?php
/**
 * 제품 상세 (모델 전환 · 사양 · 특징 · 모델 비교 · 관련 설치사례 · 이전/다음)
 * @var \App\Libraries\Site $s @var array $g @var array $cat @var string $name @var array|null $prev @var array|null $next
 * @var array $trail @var array $desc_list
 */
$this->extend('front/layout');
$this->section('content');
$L      = $s->L;
$D      = $s->tx('detail');
$models = $g['models'];
$multi  = count($models) > 1;

// 이미지 스테이지 — 여러 모델이 같은 사진을 쓰면 한 번만 출력
$seen = [];
foreach ($models as $m) {
    $src = $m['images'][0]['src'];
    $seen[$src] ??= ['im' => $m['images'][0], 'models' => []];
    $seen[$src]['models'][] = $m;
}

$subject   = str_replace('{name}', $name, $D['mailSubject'] ?? '');
$first     = str_replace('{model}', $models[0]['model'], $subject);
$subName   = $s->subName($g);
$catline   = $s->ln($cat, 'name') . (($cat['cardLabel'] ?? '') === 'subcategory' && $subName !== '' ? ' · ' . $subName : '');
$srcLine   = $catline . ($g['sourceCatalogPage'] !== '' ? ' · ' . $s->t('common.catalogPage', ['p' => $g['sourceCatalogPage']]) : '');
$lastCrumb = count($trail) - 1;
?>
<div class="pd-top"><div class="wrap"><nav aria-label="breadcrumb"><ol class="crumb"><?php foreach ($trail as $i => [$n, $h]): ?><li><?php if ($i < $lastCrumb): ?><a href="<?= esc($s->u($h)) ?>"><?= esc($n) ?></a><?php else: ?><span aria-current="page"><?= esc($n) ?></span><?php endif ?></li><?php endforeach ?></ol></nav></div></div>
<section class="sec sec-tight"><div class="wrap"><div class="pd" data-pd>
<div class="pd-stage"><?php $i = 0; foreach ($seen as $src => $st): $mnames = implode(', ', array_column($st['models'], 'model')); ?><figure data-stage="<?= esc(implode(' ', array_column($st['models'], 'id'))) ?>"<?= $i ? ' hidden' : '' ?>><div class="stage"><?= $s->img($s->a($src), ($st['im']['alt' . $s->sfx()] ?? '') ?: $name . ' ' . $mnames, $st['im']['w'] ?? null, $st['im']['h'] ?? null, '', $i > 0) ?></div><figcaption class="stage-cap"><span class="num"><?= esc($mnames) ?></span><span><?= count($st['models']) > 1 ? esc($D['sharedImage'] ?? '') : '' ?></span></figcaption></figure><?php $i++; endforeach ?></div>
<div class="pd-info"><p class="pd-cat"><?= esc($srcLine) ?></p><h1><?= esc($name) ?></h1><?php if ($L === 'ko'): ?><p class="pd-sub en" lang="en"><?= esc($g['nameEn']) ?></p><?php endif ?>
<?php if ($multi): ?><div class="pd-block"><p class="block-title" id="mt"><?= esc($D['selectModel'] ?? '') ?></p><div class="model-tabs" role="tablist" aria-labelledby="mt"><?php foreach ($models as $i => $m): ?><button type="button" class="model-tab" role="tab" id="tab-<?= esc($m['id']) ?>" aria-controls="panel-<?= esc($m['id']) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-model="<?= esc($m['id']) ?>" data-name="<?= esc($m['model']) ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= esc($m['model']) ?><small><?= esc($s->variantLabel($m, $g)) ?></small></button><?php endforeach ?></div></div><?php endif ?>
<?php foreach ($models as $i => $m):
    $review = $m['verificationStatus'] !== 'verified' && $s->showNotes;
    $ct     = $s->colorText($m, $g);
    $more   = array_slice($m['images'], 1);
    ?><div class="pd-panel" id="panel-<?= esc($m['id']) ?>" data-panel="<?= esc($m['id']) ?>"<?= $multi ? ' role="tabpanel" aria-labelledby="tab-' . esc($m['id']) . '"' : '' ?><?= $i === 0 ? '' : ' hidden' ?>><dl class="keys pd-block"><div><dt><?= esc($s->t('common.model')) ?></dt><dd><span class="big"><?= esc($m['model']) ?></span><?php if ($review): ?> <span class="badge-review"><?= esc($s->t('common.review')) ?></span><?php endif ?></dd></div><div><dt><?= esc($s->t('common.productName')) ?></dt><dd><?= esc($s->ln($m, 'name')) ?></dd></div><?php if ($m['procurementId'] !== ''): ?><div><dt><?= esc($s->t('common.procurementId')) ?></dt><dd><span class="pid num"><?= esc($m['procurementId']) ?></span></dd></div><?php endif ?><div><dt><?= esc($s->t('common.type')) ?></dt><dd><?= esc($s->powerText($m)) ?></dd></div><?php if ($ct !== ''): ?><div><dt><?= esc($s->t('common.ledColor')) ?></dt><dd><?= esc($ct) ?></dd></div><?php endif ?></dl><?php if ($m['specifications']): ?><table class="spec pd-block"><caption><?= esc(($D['specTitle'] ?? '') . ' — ' . $m['model']) ?></caption><tbody><?php foreach ($m['specifications'] as $sp): ?><tr><th scope="row"><?= esc($s->specLabel($sp)) ?></th><td><?= str_replace(' / ', '<br>', esc($sp[$L])) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?><?php if ($more): ?><div class="pd-block"><p class="block-title"><?= esc($D['moreImages'] ?? '') ?></p><div class="pd-more"><?php foreach ($more as $x): ?><a href="<?= esc($s->a($x['src'])) ?>" data-lb="more-<?= esc($m['id']) ?>" data-alt="<?= esc($m['model']) ?>"><?= $s->img($s->a($x['src']), $m['model'], $x['w'] ?? null, $x['h'] ?? null) ?></a><?php endforeach ?></div></div><?php endif ?><?php if ($review):
        $lis = [];
        $ms  = $m['modelSource'];
        if (($ms['specTable'] ?? '') !== ($ms['imageCaption'] ?? '')) {
            $lis[] = str_replace(['{a}', '{b}'], [$ms['specTable'] ?? '', $ms['imageCaption'] ?? ''], $D['reviewModel'] ?? '');
        }
        if (! empty($m['powerTypeCatalog'])) {
            $lis[] = str_replace(['{a}', '{b}'], [$m['powerTypeCatalog']['typeField'][$L] ?? '', $m['powerTypeCatalog']['powerSupplyRow'][$L] ?? ''], $D['reviewPower'] ?? '');
        }
        if (! $lis) {
            $lis[] = $D['reviewGeneric'] ?? '';
        } ?><div class="note pd-block"><h3><?= esc($D['reviewTitle'] ?? '') ?></h3><ul><?php foreach ($lis as $x): ?><li><?= esc($x) ?></li><?php endforeach ?></ul></div><?php endif ?></div><?php endforeach ?>
<div class="pd-cta"><div class="btn-row"><a class="btn btn-solid" data-inquiry data-mailto="<?= esc($s->co['email']) ?>" data-subject="<?= esc($subject) ?>" href="mailto:<?= esc($s->co['email']) ?>?subject=<?= rawurlencode($first) ?>"><?= esc($D['inquiry'] ?? '') ?></a>
<a class="btn btn-line btn-plain" href="tel:<?= esc($s->telHref()) ?>"><?= esc(($D['call'] ?? '') . ' ' . $s->tel()) ?></a></div><p class="fine"><?= esc($D['priceNote'] ?? '') ?></p></div>
</div></div></div></section>
<?php
// 제품 특징
$notes = [];
if (! empty($g['pendingDescription']) && $s->showNotes) {
    $notes[] = [$D['pendingTitle'] ?? '', $D['pendingBody'] ?? ''];
}
if (in_array('I-05', $g['issueRefs'], true) && $s->showNotes) {
    $notes[] = [$D['reviewTitle'] ?? '', $D['reviewGroup40'] ?? ''];
}
?>
<?php if ($desc_list || $notes): ?>
<section class="sec sec-tight sec-ivory"><div class="wrap"><div class="feat"><div><p class="eyebrow">FEATURES</p><h2 class="h2"><?= esc($D['featuresTitle'] ?? '') ?></h2></div>
<div><?php if ($desc_list): ?><ul class="feat-list"><?php foreach ($desc_list as $x): ?><li><?= esc($x) ?></li><?php endforeach ?></ul><?php endif ?><?php foreach ($notes as [$nt, $nb]): ?><div class="note u-mt-24<?= $desc_list ? '' : ' u-bg-white' ?>"><h3><?= esc($nt) ?></h3><p class="fine"><?= esc($nb) ?></p></div><?php endforeach ?></div></div></div></section>
<?php endif ?>
<?php
// 모델 비교 — 모델마다 값이 다른 사양 항목만
if ($multi):
    $keys = array_values(array_filter(['powerSupply', 'materials', 'size', 'powerConsumption'], fn ($k) => count(array_unique(array_map(fn ($m) => $s->specValue($m, $k), $models))) > 1));
    if (! $keys) {
        foreach ($models as $m) {
            foreach ($m['specifications'] as $sp) {
                if (($sp['key'] ?? '') === 'size') {
                    $keys = ['size'];
                    break 2;
                }
            }
        }
    }
    $heads = array_merge([$s->t('common.model'), $s->t('common.procurementId'), $s->t('common.type'), $s->t('common.ledColor')], array_map(fn ($k) => $s->t('spec.' . $k), $keys));
    ?>
<section class="sec sec-tight"><div class="wrap" data-pd-cmp><div class="sec-head sec-head-stack"><p class="eyebrow">MODELS</p><h2 class="h2"><?= esc($D['compareTitle'] ?? '') ?></h2></div>
<div class="cmp-wrap" tabindex="0" role="region" aria-label="<?= esc($D['compareTitle'] ?? '') ?>"><table class="cmp"><thead><tr><?php foreach ($heads as $hd): ?><th scope="col"><?= esc($hd) ?></th><?php endforeach ?></tr></thead><tbody><?php foreach ($models as $m): ?><tr data-row="<?= esc($m['id']) ?>"><th scope="row"><button type="button" data-pick="<?= esc($m['id']) ?>"><?= esc($m['model']) ?></button></th><td class="num"><?= esc($m['procurementId']) ?></td><td><?= esc($s->powerText($m)) ?></td><td><?= esc($s->colorText($m, $g) ?: '–') ?></td><?php foreach ($keys as $k): ?><td><?= esc($s->specValue($m, $k) ?: '–') ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div></div></section>
<?php endif ?>
<?php
// 관련 설치사례
$ids = array_values(array_filter($g['installationCaseIds'], fn ($x) => isset($s->imap[$x])));
if ($ids):
    $scenesUsed = array_unique(array_map(fn ($x) => $s->imap[$x]['scene'], $ids));
    $q = count($scenesUsed) > 1 ? '?category=' . $g['category'] : '?scene=' . $s->imap[$ids[0]]['scene'];
    ?>
<section class="sec sec-tight"><div class="wrap"><div class="sec-head"><div><p class="eyebrow">APPLICATIONS</p><h2 class="h2"><?= esc($D['relatedTitle'] ?? '') ?></h2></div><p class="lead u-lead-sm"><?= esc($g['category'] === 'road-stud' ? ($D['relatedNoteRoad'] ?? '') : ($D['relatedNoteLighting'] ?? '')) ?></p></div>
<div class="rel-grid"><?php foreach (array_slice($ids, 0, 8) as $iid): $it = $s->imap[$iid];
    $cap = implode(' · ', array_filter([$s->sceneName($it), $it['sourceCatalogPage'] !== '' ? $s->t('common.catalogPage', ['p' => $it['sourceCatalogPage']]) : ''])); ?><a href="<?= esc($s->a($it['image'])) ?>" data-lb="rel" data-cap="<?= esc($cap) ?>" data-alt="<?= esc($s->instAlt($it)) ?>"><?= $s->instImg($iid, null, true) ?></a><?php endforeach ?></div><div class="sec-foot"><a class="arrow-link" href="<?= esc($s->u('applications' . $q)) ?>"><?= esc($s->t('common.viewAll')) ?> (<?= esc($s->t('common.countPhotos', ['n' => count($ids)])) ?>)</a></div></div></section>
<?php endif ?>
<section class="sec-tight u-pt-0"><div class="wrap"><nav class="pd-nav" aria-label="<?= esc($s->t('nav.products')) ?>"><?php if ($prev): ?><a class="prev" href="<?= esc($s->u('products/' . $prev['id'])) ?>"><small>← <?= esc($D['prevProduct'] ?? '') ?></small><strong><?= esc($s->ln($prev, 'name')) ?></strong></a><?php else: ?><span></span><?php endif ?><a class="list" href="<?= esc($s->u($cat['page'])) ?>"><?= esc($D['backToList'] ?? '') ?></a><?php if ($next): ?><a class="next" href="<?= esc($s->u('products/' . $next['id'])) ?>"><small><?= esc($D['nextProduct'] ?? '') ?> →</small><strong><?= esc($s->ln($next, 'name')) ?></strong></a><?php else: ?><span></span><?php endif ?></nav></div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
