<?php
/** 관리자 추가/수정 @var array|null $user */
$this->extend('admin/layout');
$this->section('content');
$isNew = $user === null;
?>
<div class="head"><h1><?= $isNew ? '관리자 추가' : '관리자 수정' ?></h1><a class="btn ghost" href="<?= esc(site_url('admin/admin-users')) ?>">목록</a></div>
<form class="card form narrow" action="<?= esc(site_url($isNew ? 'admin/admin-users/store' : 'admin/admin-users/update/' . $user['id'])) ?>" method="post" autocomplete="off">
<?= csrf_field() ?>
<label class="f"><span class="f-l">아이디</span><?php if ($isNew): ?><input name="username" value="<?= esc(old('username')) ?>" required pattern="[a-z0-9._\-]{3,50}" maxlength="50"><small class="hint">영문 소문자·숫자·. _ - 로 3~50자</small><?php else: ?><input value="<?= esc($user['username']) ?>" disabled><?php endif ?></label>
<label class="f"><span class="f-l">이름</span><input name="name" value="<?= esc(old('name', $user['name'] ?? '')) ?>" maxlength="50"></label>
<label class="f"><span class="f-l"><?= $isNew ? '비밀번호' : '새 비밀번호 (바꿀 때만 입력)' ?></span><input type="password" name="password" <?= $isNew ? 'required ' : '' ?>minlength="10" autocomplete="new-password"><small class="hint">10자 이상, 영문과 숫자 포함</small></label>
<label class="f"><span class="f-l">비밀번호 확인</span><input type="password" name="password_confirm" <?= $isNew ? 'required ' : '' ?>minlength="10" autocomplete="new-password"></label>
<div class="actions"><button class="btn primary" type="submit">저장</button></div>
</form>
<?php $this->endSection() ?>
