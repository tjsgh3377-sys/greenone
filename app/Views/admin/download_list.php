<?php
/** 자료실 목록 @var array $rows */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><div><h1>자료실</h1><p class="muted">‘대표 카탈로그’로 지정한 파일이 홈페이지의 모든 카탈로그 다운로드 버튼에 연결됩니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/downloads/create')) ?>">+ 자료 등록</a></div>
<section class="card tbl-wrap">
<table class="tbl"><thead><tr><th>순서</th><th>제목</th><th>파일</th><th>등록일</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $r['sort_order'] ?></td><td><a href="<?= esc(site_url('admin/downloads/edit/' . $r['id'])) ?>"><?= esc($r['title_ko']) ?></a><?= $r['is_primary'] ? ' <span class="badge done">대표 카탈로그</span>' : '' ?></td>
<td><a href="<?= esc(base_url($r['file_path'])) ?>" target="_blank" rel="noopener">PDF</a> <span class="muted"><?= esc(format_bytes((int) $r['file_size'])) ?></span></td><td><?= esc($r['file_date']) ?></td><td><?= $r['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/downloads/edit/' . $r['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/downloads/delete/' . $r['id']), 'label' => $r['title_ko']]) ?></td></tr><?php endforeach ?>
</tbody></table>
</section>
<?php $this->endSection() ?>
