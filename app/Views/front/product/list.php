<?php
/**
 * 제품 카테고리 목록 (필터·검색)
 * @var \App\Libraries\Site $s @var array $C @var array $gs @var array $trail @var string $name @var string $eyebrow @var string $lead
 */
$this->extend('front/layout');
$this->section('content');
$X    = $s->tx('productList');
$subs = array_values(array_filter($s->pr['subcategories'], fn ($x) => $x['category'] === $C['id']));
$usedPower = [];
foreach ($gs as $g) {
    foreach ($g['powerTypes'] as $p) {
        $usedPower[$p] = true;
    }
}
$powerKeys = array_values(array_filter(['electric', 'solar', 'hybrid', 'battery'], fn ($k) => isset($usedPower[$k])));
$nModels   = array_sum(array_map(fn ($g) => count($g['models']), $gs));
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $eyebrow, 'h1' => $name, 'lead' => $lead, 'trail' => $trail]) ?>
<section class="sec sec-tight"><div class="wrap" data-plist>
<div class="toolbar"><div class="tb-row"><span class="tb-label" id="f-type"><?= esc($X['filterType'] ?? '') ?></span><div class="chips" role="group" aria-labelledby="f-type"><button type="button" class="chip" data-filter="sub" data-value="" aria-pressed="true"><?= esc($s->t('common.all')) ?></button><?php foreach ($subs as $sc): ?><button type="button" class="chip" data-filter="sub" data-value="<?= esc($sc['id']) ?>" aria-pressed="false"><?= esc($s->ln($sc, 'name')) ?></button><?php endforeach ?></div></div><?php if (! empty($C['showPowerFilter']) && count($powerKeys) > 1): ?><div class="tb-row"><span class="tb-label" id="f-power"><?= esc($X['filterPower'] ?? '') ?></span><div class="chips" role="group" aria-labelledby="f-power"><button type="button" class="chip" data-filter="power" data-value="" aria-pressed="true"><?= esc($s->t('common.all')) ?></button><?php foreach ($powerKeys as $k): ?><button type="button" class="chip" data-filter="power" data-value="<?= esc($k) ?>" aria-pressed="false"><?= esc($s->powerShort($k)) ?></button><?php endforeach ?></div></div><?php endif ?>
<div class="tb-search"><div class="search"><label class="vh" for="q"><?= esc($X['searchLabel'] ?? '') ?></label><input id="q" type="search" data-search placeholder="<?= esc($X['searchPlaceholder'] ?? '') ?>" autocomplete="off" spellcheck="false">
<button type="button" class="search-clear" data-search-clear aria-label="<?= esc($X['reset'] ?? '') ?>" hidden>×</button></div>
<p class="tb-count"><?= str_replace('{n}', '<b data-count>' . count($gs) . '</b>', esc($s->t('common.count'))) ?> · <?= esc($s->t('productList.modelsCount', ['n' => $nModels])) ?></p></div></div>
<div class="pgrid<?= (int) ($C['columns'] ?? 3) === 4 ? ' cols4' : '' ?>"><?php foreach ($gs as $g): ?><?= view('front/partials/pcard', ['s' => $s, 'g' => $g]) ?><?php endforeach ?></div>
<p class="empty" data-empty hidden><?= esc($s->t('common.noResult')) ?> <button type="button" class="arrow-link u-ml-12" data-reset><?= esc($X['reset'] ?? '') ?></button></p>
</div></section>
<?= view('front/partials/cta_band', ['s' => $s]) ?>
<?php $this->endSection() ?>
