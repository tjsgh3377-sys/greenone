<?php
/** 문의 상세 @var array $row */
$this->extend('admin/layout');
$this->section('content');
$S = \App\Controllers\Admin\Inquiry::STATUS;
?>
<div class="head"><h1>문의 상세</h1><a class="btn ghost" href="<?= esc(site_url('admin/inquiries')) ?>">목록</a></div>
<section class="card">
<dl class="dl">
<dt>접수일</dt><dd><?= esc((string) $row['created_at']) ?> (<?= $row['lang'] === 'en' ? '영문' : '국문' ?> 페이지)</dd>
<dt>문의 유형</dt><dd><?= esc($row['inquiry_type']) ?></dd>
<dt>이름</dt><dd><?= esc($row['name']) ?></dd>
<dt>회사 / 기관</dt><dd><?= esc($row['company']) ?></dd>
<dt>연락처</dt><dd><?php if ($row['phone'] !== ''): ?><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $row['phone'])) ?>"><?= esc($row['phone']) ?></a><?php endif ?></dd>
<dt>이메일</dt><dd><?php if ($row['email'] !== ''): ?><a href="mailto:<?= esc($row['email']) ?>"><?= esc($row['email']) ?></a><?php endif ?></dd>
<dt>관심 제품</dt><dd><?= esc($row['product']) ?></dd>
<dt>문의 내용</dt><dd><?= esc($row['message']) ?></dd>
</dl>
</section>
<form class="card form narrow" action="<?= esc(site_url('admin/inquiries/update/' . $row['id'])) ?>" method="post">
<?= csrf_field() ?>
<h2>처리</h2>
<label class="f"><span class="f-l">상태</span><select name="status"><?php foreach ($S as $k => $v): ?><option value="<?= esc($k) ?>"<?= $row['status'] === $k ? ' selected' : '' ?>><?= esc($v) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">내부 메모</span><textarea name="memo" maxlength="5000"><?= esc((string) $row['memo']) ?></textarea></label>
<div class="actions"><button class="btn primary" type="submit">저장</button></div>
</form>
<?php $this->endSection() ?>
