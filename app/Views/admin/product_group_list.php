<?php
/**
 * 제품군 목록 (카테고리별)
 * @var array $categories @var int $category_id @var array $groups @var array $counts [group_id => 모델 수] @var array $thumbs [group_id => 이미지 경로]
 */
$this->extend('admin/layout');
$this->section('content');
$by_cat = [];
foreach ($groups as $g) {
    $by_cat[$g['category_id']][] = $g;
}
$cat_names = array_column($categories, 'name_ko', 'id');
$sections  = [];
foreach ($categories as $c) {
    if (isset($by_cat[$c['id']])) {
        $sections[$c['id']] = $by_cat[$c['id']];
    }
}
$sections += $by_cat; // 카테고리가 지워진 제품군은 맨 뒤에
?>
<div class="head"><div><h1>제품 관리</h1><p class="muted">제품군 하나가 홈페이지 제품 상세페이지 하나입니다. 제품군을 열어 모델(규격)을 추가·수정하세요. 모델이 하나도 없는 제품군은 홈페이지에 나오지 않습니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/product-groups/create') . ($category_id ? '?category=' . $category_id : '')) ?>">+ 제품군 등록</a></div>
<nav class="tabs-inline"><a href="<?= esc(site_url('admin/product-groups')) ?>"<?= $category_id === 0 ? ' class="on"' : '' ?>>전체</a><?php foreach ($categories as $c): ?><a href="<?= esc(site_url('admin/product-groups') . '?category=' . $c['id']) ?>"<?= $category_id === $c['id'] ? ' class="on"' : '' ?>><?= esc($c['name_ko']) ?></a><?php endforeach ?></nav>
<?php if (! $groups): ?><section class="card"><p class="muted">등록된 제품군이 없습니다.</p></section><?php endif ?>
<?php foreach ($sections as $cid => $list): ?>
<section class="card tbl-wrap">
<h2><?= esc($cat_names[$cid] ?? '카테고리 없음') ?> <span class="muted"><?= count($list) ?>개</span></h2>
<table class="tbl"><thead><tr><th>순서</th><th>이미지</th><th>제품군</th><th>식별자</th><th>모델 수</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($list as $g): ?><tr class="<?= $g['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $g['sort_order'] ?></td>
<td><?php if (! empty($thumbs[$g['id']])): ?><img class="thumb" src="<?= esc(base_url($thumbs[$g['id']])) ?>" alt="" loading="lazy"><?php else: ?><span class="muted">없음</span><?php endif ?></td>
<td><a href="<?= esc(site_url('admin/product-groups/edit/' . $g['id'])) ?>"><?= esc($g['name_ko']) ?></a><?= $g['verification_status'] === 'review' ? ' <span class="badge new">확인 필요</span>' : '' ?></td>
<td class="muted"><?= esc($g['slug']) ?></td><td><?= (int) ($counts[$g['id']] ?? 0) ?></td>
<td><?= $g['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/product-groups/edit/' . $g['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/product-groups/delete/' . $g['id']), 'label' => $g['name_ko']]) ?></td></tr><?php endforeach ?>
</tbody></table>
</section>
<?php endforeach ?>
<?php $this->endSection() ?>
