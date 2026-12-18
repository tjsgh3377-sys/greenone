<?php
/** 대시보드 @var array $counts @var array $recent */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><h1>대시보드</h1><p class="muted">홈페이지 콘텐츠 현황과 최근 문의입니다.</p></div>
<div class="stats"><?php foreach ($counts as [$label, $n, $to]): ?><a class="stat" href="<?= esc(site_url('admin/' . $to)) ?>"><span><?= esc($label) ?></span><b><?= (int) $n ?></b></a><?php endforeach ?></div>
<section class="card">
<h2>최근 문의</h2>
<?php if (! $recent): ?><p class="muted">아직 접수된 문의가 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>접수일</th><th>유형</th><th>이름</th><th>회사</th><th>상태</th></tr></thead><tbody>
<?php foreach ($recent as $q): ?><tr><td><?= esc(substr((string) $q['created_at'], 0, 16)) ?></td><td><?= esc($q['inquiry_type']) ?></td><td><a href="<?= esc(site_url('admin/inquiries/show/' . $q['id'])) ?>"><?= esc($q['name']) ?></a></td><td><?= esc($q['company']) ?></td><td><span class="badge <?= esc($q['status']) ?>"><?= esc(\App\Controllers\Admin\Inquiry::STATUS[$q['status']] ?? $q['status']) ?></span></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<section class="card">
<h2>바로가기</h2>
<p class="btn-row"><a class="btn" href="<?= esc(site_url('admin/product-groups/create')) ?>">제품군 등록</a><a class="btn" href="<?= esc(site_url('admin/installations/create')) ?>">설치사례 등록</a><a class="btn" href="<?= esc(site_url('admin/site-texts')) ?>">페이지 문구 수정</a><a class="btn" href="<?= esc(site_url('admin/settings')) ?>">회사 정보 · 메인 이미지</a></p>
</section>
<?php $this->endSection() ?>
