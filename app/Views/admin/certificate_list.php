<?php
/** 인증서 · 지식재산권 목록 @var string $kind @var array $rows */
$this->extend('admin/layout');
$this->section('content');
$kinds    = \App\Controllers\Admin\Certificate::KINDS;
$ip_types = \App\Controllers\Admin\Certificate::IP_TYPES;
?>
<div class="head"><div><h1>인증서 · 지식재산권</h1><p class="muted">홈페이지 [인증현황] 페이지에 표시됩니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/certificates/create') . '?kind=' . $kind) ?>">+ <?= esc($kinds[$kind]) ?> 등록</a></div>
<nav class="tabs-inline"><?php foreach ($kinds as $k => $label): ?><a href="<?= esc(site_url('admin/certificates') . '?kind=' . $k) ?>"<?= $kind === $k ? ' class="on"' : '' ?>><?= esc($label) ?></a><?php endforeach ?></nav>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">등록된 항목이 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>순서</th><th>이미지</th><th>이름</th><?= $kind === 'ip' ? '<th>종류</th><th>등록번호</th>' : '<th>발급기관</th><th>유효기간</th>' ?><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $r['sort_order'] ?></td>
<td><?php if ($r['image'] !== ''): ?><img class="thumb" src="<?= esc(base_url($r['image'])) ?>" alt="" loading="lazy"><?php endif ?></td>
<td><a href="<?= esc(site_url('admin/certificates/edit/' . $r['id'])) ?>"><?= esc($r['name_ko']) ?></a></td>
<?php if ($kind === 'ip'): ?><td><?= esc($ip_types[$r['doc_type']] ?? $r['doc_type']) ?></td><td><?= esc($r['reg_no'] ?: $r['app_no']) ?></td><?php else: ?><td><?= esc($r['issuer']) ?></td><td><?= esc($r['valid_until']) ?></td><?php endif ?>
<td><?= $r['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/certificates/edit/' . $r['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/certificates/delete/' . $r['id']), 'label' => $r['name_ko']]) ?></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<?php $this->endSection() ?>
