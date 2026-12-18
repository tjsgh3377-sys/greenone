<?php
/**
 * 관리자 공통 레이아웃
 * @var string $title @var string $active (왼쪽 메뉴 강조) @var array $menu @var string $admin_name @var bool|null $bare (로그인 화면)
 */
$bare ??= false;
$errors  = session()->getFlashdata('errors') ?? [];
$success = session()->getFlashdata('success');
?><!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="same-origin">
<title><?= esc(($title ?? '') !== '' ? $title . ' — ' : '') ?>GreenOne ADMIN</title>
<link rel="icon" href="<?= esc(base_url('favicon.ico')) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="<?= esc(base_url('css/admin.css')) ?>">
</head>
<body class="<?= $bare ? 'is-bare' : '' ?>">
<?php if ($bare): ?>
<main class="bare"><?= $this->renderSection('content') ?></main>
<?php else: ?>
<header class="top">
<a class="top-logo" href="<?= esc(site_url('admin')) ?>"><img src="<?= esc(base_url('images/brand/logo.png')) ?>" alt="GreenOne" width="750" height="140"><b>ADMIN</b></a>
<div class="top-act">
<a class="btn ghost sm" href="<?= esc(base_url('ko/')) ?>" target="_blank" rel="noopener">홈페이지 보기</a>
<a class="btn ghost sm" href="<?= esc(site_url('admin/account')) ?>"><?= esc($admin_name) ?> · 비밀번호 변경</a>
<a class="btn ghost sm" href="<?= esc(site_url('admin/logout')) ?>">로그아웃</a>
</div>
</header>
<div class="body">
<nav class="side" aria-label="관리 메뉴"><?php foreach ($menu as [$path, $label]): ?><a href="<?= esc(site_url('admin/' . $path)) ?>"<?= $path === $active ? ' class="on" aria-current="page"' : '' ?>><?= esc($label) ?></a><?php endforeach ?></nav>
<main class="view">
<?php if ($success): ?><div class="flash ok" role="status"><?= esc($success) ?></div><?php endif ?>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div><?php endif ?>
<?= $this->renderSection('content') ?>
</main>
</div>
<?php endif ?>
<script src="<?= esc(base_url('js/admin.js')) ?>" defer></script>
</body>
</html>
