<?php
/**
 * 404 페이지
 * @var \App\Libraries\Site|null $s @var string $lang
 */
if ($s === null): ?><!DOCTYPE html>
<html lang="<?= esc($lang) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Page not found — GreenOne</title><link rel="stylesheet" href="<?= esc(base_url('css/site.css')) ?>"></head>
<body><main class="nf"><p class="nf-code">404</p><h1>페이지를 찾을 수 없습니다 · Page not found</h1><p><a class="btn btn-line" href="<?= esc(base_url('ko/')) ?>">홈으로</a> <a class="btn btn-line" href="<?= esc(base_url('en/')) ?>">Home</a></p></main></body>
</html>
<?php return; endif;

$this->extend('front/layout');
$this->section('content'); ?>
<section class="sec nf"><div class="wrap">
<p class="nf-code" aria-hidden="true">404</p>
<h1 class="h2"><?= esc($s->t('notFound.h1')) ?></h1>
<p class="lead"><?= esc($s->t('notFound.lead')) ?></p>
<p class="u-mt-32"><a class="btn btn-solid" href="<?= esc($s->u('')) ?>"><?= esc($s->t('notFound.cta')) ?></a></p>
</div></section>
<?php $this->endSection() ?>
