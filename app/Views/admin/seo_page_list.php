<?php
/** 검색(SEO) 설정 목록 @var array $rows */
$this->extend('admin/layout');
$this->section('content');
?>
<div class="head"><div><h1>검색(SEO) 설정</h1><p class="muted">페이지별 검색 결과 제목·설명과 SNS 공유 이미지를 정합니다. 설정이 없는 페이지는 페이지 문구의 기본 제목·설명을 씁니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/seo-pages/create')) ?>">+ 페이지 설정 추가</a></div>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">등록된 설정이 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>페이지</th><th>검색 제목 (국문)</th><th>공유 이미지</th><th>검색 제외</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="<?= esc(site_url('admin/seo-pages/edit/' . $r['id'])) ?>"><?= $r['page_key'] === '' ? '홈 (메인)' : esc('/' . $r['page_key']) ?></a></td><td><?= esc($r['title_ko']) ?></td>
<td><?php if ($r['og_image'] !== ''): ?><img class="thumb" src="<?= esc(base_url($r['og_image'])) ?>" alt="" loading="lazy"><?php else: ?><span class="muted">기본</span><?php endif ?></td>
<td><?= $r['noindex'] ? '<span class="badge hidden-item">제외</span>' : '' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/seo-pages/edit/' . $r['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/seo-pages/delete/' . $r['id']), 'label' => $r['page_key'] === '' ? '홈' : $r['page_key']]) ?></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<?php $this->endSection() ?>
