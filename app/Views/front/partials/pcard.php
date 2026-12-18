<?php
/**
 * 제품군 카드 (목록 필터·검색용 data 속성 포함)
 * @var \App\Libraries\Site $s @var array $g
 */
$im     = $s::groupImage($g);
$models = array_column($g['models'], 'model');
$shown  = implode(' · ', array_slice($models, 0, 3)) . (count($models) > 3 ? ' +' . (count($models) - 3) : '');
$search = [$g['nameKo'], $g['nameEn']];
foreach ($g['models'] as $m) {
    $search[] = implode(' ', [$m['model'], $m['procurementId'], $m['nameKo'], $m['nameEn'], $m['modelSource']['specTable'] ?? '', $m['modelSource']['imageCaption'] ?? '']);
}
$power = implode(' ', array_filter($g['powerTypes'], fn ($x) => isset($s::POWER_SHORT[$x])));
$cat   = $s->cat[$g['category']];
$label = $s->ln($g, 'name');
$catLabel = (($cat['cardLabel'] ?? '') === 'subcategory' ? $s->subName($g) : '') ?: $s->ln($cat, 'name');
?><a class="pcard" href="<?= esc($s->u('products/' . $g['id'])) ?>" data-card data-sub="<?= esc($g['subcategory']) ?>" data-power="<?= esc($power) ?>" data-search="<?= esc(implode(' ', $search)) ?>"><div class="pcard-img"><?= $s->img($s->a($im['src']), $label, $im['w'] ?? null, $im['h'] ?? null) ?></div><div class="pcard-body"><span class="pcard-cat"><?= esc($catLabel) ?></span><h3><?= esc($label) ?></h3><p class="pcard-models"><?= esc($shown) ?></p><p class="pcard-foot"><span><?= esc($s->powerLabel($g)) ?></span></p></div></a>
