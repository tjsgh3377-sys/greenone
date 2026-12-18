<?php
/** 내 비밀번호 변경 */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><h1>비밀번호 변경</h1><p class="muted">10자 이상, 영문과 숫자를 섞어 주세요.</p></div>
<form class="card form narrow" action="<?= esc(site_url('admin/account/password')) ?>" method="post" autocomplete="off">
<?= csrf_field() ?>
<label class="f"><span class="f-l">현재 비밀번호</span><input type="password" name="current_password" required autocomplete="current-password"></label>
<label class="f"><span class="f-l">새 비밀번호</span><input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
<label class="f"><span class="f-l">새 비밀번호 확인</span><input type="password" name="new_password_confirm" required minlength="10" autocomplete="new-password"></label>
<div class="actions"><button class="btn primary" type="submit">변경</button></div>
</form>
<?php $this->endSection() ?>
