<?php
/** 제품 카테고리 목록 @var array $rows @var array $counts @var array $sub_counts */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><div><h1>제품 카테고리</h1><p class="muted">카테고리 하나가 홈페이지 제품 목록 페이지(예: /ko/road-stud) 하나입니다. 세부 분류는 카테고리 수정 화면에서 관리합니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/categories/create')) ?>">+ 카테고리 등록</a></div>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">등록된 카테고리가 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>순서</th><th>이름</th><th>식별자</th><th>세부 분류</th><th>제품군</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $r['sort_order'] ?></td><td><a href="<?= esc(site_url('admin/categories/edit/' . $r['id'])) ?>"><?= esc($r['name_ko']) ?></a> <span class="muted"><?= esc($r['name_en']) ?></span></td>
<td class="muted"><?= esc($r['slug']) ?></td><td><?= (int) ($sub_counts[$r['id']] ?? 0) ?></td><td><a href="<?= esc(site_url('admin/product-groups') . '?category=' . $r['id']) ?>"><?= (int) ($counts[$r['id']] ?? 0) ?></a></td>
<td><?= $r['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/categories/edit/' . $r['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/categories/delete/' . $r['id']), 'label' => $r['name_ko']]) ?></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<?php $this->endSection() ?>
