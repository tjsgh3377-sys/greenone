<?php
/** 검색(SEO) 설정 추가/수정 @var array|null $row */
$this->extend('admin/layout');
$this->section('content');
$is_new = $row === null;
$v      = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
$key    = $is_new ? '' : $row['page_key'];
?>
<div class="head"><div><h1><?= $is_new ? '검색 설정 추가' : '검색 설정 수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= $key === '' ? '홈 (메인)' : esc('/' . $key) ?></p><?php endif ?></div>
<p class="btn-row"><?php if (! $is_new): ?><a class="btn ghost" href="<?= esc(base_url('ko/' . $key) . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><?php endif ?><a class="btn ghost" href="<?= esc(site_url('admin/seo-pages')) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/seo-pages/store' : 'admin/seo-pages/update/' . $row['id'])) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<label class="f"><span class="f-l">페이지 주소</span><input name="page_key" value="<?= esc($v('page_key')) ?>" maxlength="150" placeholder="예: about, road-stud, products/lt-accent (홈은 비워 두거나 index)"><small class="hint">홈페이지 주소에서 /ko/ 뒤의 부분입니다. 국문·영문 페이지에 함께 적용됩니다. 비우거나 index 를 입력하면 홈(메인)입니다.</small></label>
<div class="grid2">
<label class="f"><span class="f-l">검색 제목 (국문)</span><input name="title_ko" value="<?= esc($v('title_ko')) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">검색 제목 (영문)</span><input name="title_en" value="<?= esc($v('title_en')) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">검색 설명 (국문)</span><textarea name="desc_ko" rows="3"><?= esc($v('desc_ko')) ?></textarea><small class="hint">80~120자 정도가 적당합니다.</small></label>
<label class="f"><span class="f-l">검색 설명 (영문)</span><textarea name="desc_en" rows="3"><?= esc($v('desc_en')) ?></textarea></label>
</div>
<?= view('admin/partials/image_field', ['name' => 'og_image', 'src' => $is_new ? null : ($row['og_image'] ?: null), 'label' => 'SNS 공유 이미지', 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 1200×630px 가로형 권장. 비워 두면 기본 이미지를 씁니다.']) ?>
<div class="checks">
<?php if (! $is_new && $row['og_image'] !== ''): ?><label class="check"><input type="checkbox" name="og_image_remove" value="1"> 공유 이미지 삭제 (기본 이미지 사용)</label><?php endif ?>
<label class="check"><input type="checkbox" name="noindex" value="1"<?= $v('noindex') ? ' checked' : '' ?>> 검색엔진에 노출하지 않기 (noindex)</label>
</div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/seo-pages')) ?>">목록</a></div>
</form>
<?php $this->endSection() ?>
