<?php
/** 관리자 계정 목록 @var array $users @var int $me */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><h1>관리자 계정</h1><a class="btn primary" href="<?= esc(site_url('admin/admin-users/create')) ?>">+ 관리자 추가</a></div>
<section class="card">
<table class="tbl"><thead><tr><th>아이디</th><th>이름</th><th>최근 로그인</th><th>등록일</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td><?= esc($u['username']) ?><?= (int) $u['id'] === $me ? ' <span class="badge">나</span>' : '' ?></td><td><?= esc($u['name']) ?></td><td><?= esc((string) $u['last_login_at']) ?></td><td><?= esc(substr((string) $u['created_at'], 0, 10)) ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/admin-users/edit/' . $u['id'])) ?>">수정</a><?php if ((int) $u['id'] !== $me): ?><?= view('admin/partials/delete_button', ['url' => site_url('admin/admin-users/delete/' . $u['id']), 'label' => $u['username']]) ?><?php endif ?></td></tr><?php endforeach ?>
</tbody></table>
</section>
<?php $this->endSection() ?>
