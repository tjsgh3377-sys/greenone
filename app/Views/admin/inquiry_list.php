<?php
/** 문의 목록 @var array $rows @var \CodeIgniter\Pager\Pager $pager @var string $status */
$this->extend('admin/layout');
$this->section('content');
$S = \App\Controllers\Admin\Inquiry::STATUS;
?>
<div class="head"><div><h1>문의 내역</h1><p class="muted">홈페이지 문의하기 양식으로 접수된 내용입니다.</p></div></div>
<nav class="tabs-inline"><a href="<?= esc(site_url('admin/inquiries')) ?>"<?= $status === '' ? ' class="on"' : '' ?>>전체</a><?php foreach ($S as $k => $v): ?><a href="<?= esc(site_url('admin/inquiries') . '?status=' . $k) ?>"<?= $status === $k ? ' class="on"' : '' ?>><?= esc($v) ?></a><?php endforeach ?></nav>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">문의가 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>접수일</th><th>유형</th><th>이름</th><th>회사</th><th>연락처</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $q): ?><tr><td><?= esc(substr((string) $q['created_at'], 0, 16)) ?></td><td><?= esc($q['inquiry_type']) ?><?= $q['lang'] === 'en' ? ' <span class="badge">EN</span>' : '' ?></td><td><a href="<?= esc(site_url('admin/inquiries/show/' . $q['id'])) ?>"><?= esc($q['name']) ?></a></td><td><?= esc($q['company']) ?></td><td><?= esc($q['phone'] ?: $q['email']) ?></td><td><span class="badge <?= esc($q['status']) ?>"><?= esc($S[$q['status']] ?? $q['status']) ?></span></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/inquiries/show/' . $q['id'])) ?>">보기</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/inquiries/delete/' . $q['id']), 'label' => $q['name'] . ' 문의']) ?></td></tr><?php endforeach ?>
</tbody></table>
<?= $pager->links() ?>
<?php endif ?>
</section>
<?php $this->endSection() ?>
