<?php
/**
 * 설치사례 목록
 * @var array $rows @var \CodeIgniter\Pager\Pager $pager @var array $categories @var array $scenes @var int $category_id @var int $scene_id
 */
$this->extend('admin/layout');
$this->section('content');
$cat_names   = array_column($categories, 'name_ko', 'id');
$scene_names = array_column($scenes, 'name_ko', 'id');
$query       = http_build_query(array_filter(['category' => $category_id, 'scene' => $scene_id]));
?>
<div class="head"><div><h1>설치사례</h1><p class="muted">설치사례 페이지, 제품 상세페이지 하단, 메인 갤러리에 쓰이는 사진입니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/installations/create') . ($query !== '' ? '?' . $query : '')) ?>">+ 설치사례 등록</a></div>
<form class="card filters" action="<?= esc(site_url('admin/installations')) ?>" method="get">
<label class="f"><span class="f-l">카테고리</span><select name="category"><option value="">전체</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $category_id === $c['id'] ? ' selected' : '' ?>><?= esc($c['name_ko']) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">설치 유형</span><select name="scene"><option value="">전체</option><?php foreach ($scenes as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $scene_id === $s['id'] ? ' selected' : '' ?>><?= esc(($cat_names[$s['category_id']] ?? '') . ' › ' . $s['name_ko']) ?></option><?php endforeach ?></select></label>
<div class="btn-row"><button class="btn" type="submit">보기</button><?php if ($query !== ''): ?><a class="btn ghost" href="<?= esc(site_url('admin/installations')) ?>">초기화</a><?php endif ?></div>
</form>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">설치사례가 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>순서</th><th>사진</th><th>식별자 · 제목</th><th>카테고리</th><th>설치 유형</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $r['sort_order'] ?></td>
<td><?php if (($r['thumb'] ?: $r['image']) !== ''): ?><img class="thumb" src="<?= esc(base_url($r['thumb'] ?: $r['image'])) ?>" alt="" loading="lazy"><?php endif ?></td>
<td><a href="<?= esc(site_url('admin/installations/edit/' . $r['id'])) ?>"><?= esc($r['slug']) ?></a><?php if ($r['title_ko'] !== ''): ?><br><span class="muted"><?= esc($r['title_ko']) ?></span><?php endif ?></td>
<td><?= esc($cat_names[$r['category_id']] ?? '') ?></td><td><?= esc($scene_names[$r['scene_id'] ?? 0] ?? '') ?></td>
<td><?= $r['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/installations/edit/' . $r['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/installations/delete/' . $r['id']), 'label' => $r['slug']]) ?></td></tr><?php endforeach ?>
</tbody></table>
<?= $pager->links() ?>
<?php endif ?>
</section>
<?php $this->endSection() ?>
