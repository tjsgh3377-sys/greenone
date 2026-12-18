<?php
/** 관리자 로그인 */
$this->extend('admin/layout');
$this->section('content');
$errors = session()->getFlashdata('errors') ?? [];
?>
<form class="login-box" action="<?= esc(site_url('admin/login')) ?>" method="post" autocomplete="off">
<?= csrf_field() ?>
<img src="<?= esc(base_url('images/brand/logo.png')) ?>" alt="GreenOne 그린원 주식회사" width="750" height="140">
<h1>GreenOne ADMIN</h1>
<?php if ($errors): ?><div class="flash err" role="alert"><?php foreach ($errors as $e): ?><p><?= esc($e) ?></p><?php endforeach ?></div><?php endif ?>
<label class="f"><span class="f-l">아이디</span><input name="username" value="<?= esc(old('username')) ?>" required autocomplete="username" maxlength="50"></label>
<label class="f"><span class="f-l">비밀번호</span><input name="password" type="password" required autocomplete="current-password"></label>
<button class="btn primary" type="submit">로그인</button>
<p class="muted">그린원 홈페이지 관리자 전용 페이지입니다.</p>
</form>
<?php $this->endSection() ?>
