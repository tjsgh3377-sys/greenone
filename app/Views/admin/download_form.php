<?php
/** 자료 등록/수정 @var array|null $row */
$this->extend('admin/layout');
$this->section('content');
$isNew = $row === null;
$v = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
?>
<div class="head"><h1><?= $isNew ? '자료 등록' : '자료 수정' ?></h1><a class="btn ghost" href="<?= esc(site_url('admin/downloads')) ?>">목록</a></div>
<form class="card form" action="<?= esc(site_url($isNew ? 'admin/downloads/store' : 'admin/downloads/update/' . $row['id'])) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="grid2">
<label class="f"><span class="f-l">제목 (국문) *</span><input name="title_ko" value="<?= esc($v('title_ko')) ?>" required maxlength="200"></label>
<label class="f"><span class="f-l">제목 (영문)</span><input name="title_en" value="<?= esc($v('title_en')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">설명 (국문)</span><textarea name="desc_ko"><?= esc($v('desc_ko')) ?></textarea></label>
<label class="f"><span class="f-l">설명 (영문)</span><textarea name="desc_en"><?= esc($v('desc_en')) ?></textarea></label>
</div>
<div class="f"><span class="f-l">PDF 파일<?= $isNew ? ' *' : '' ?></span><?php if (! $isNew && $row['file_path'] !== ''): ?><p class="muted">현재 파일: <a href="<?= esc(base_url($row['file_path'])) ?>" target="_blank" rel="noopener"><?= esc(basename($row['file_path'])) ?></a> (<?= esc(format_bytes((int) $row['file_size'])) ?>) — 새 파일을 선택하면 교체됩니다.</p><?php endif ?>
<input type="file" name="file" accept=".pdf,application/pdf"<?= $isNew ? ' required' : '' ?>><small class="hint">PDF, 최대 <?= (int) config('Upload')->maxPdfMB ?>MB</small></div>
<div class="grid3">
<label class="f"><span class="f-l">식별자 (영문)</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="60" placeholder="예: catalog-2027"><small class="hint">비우면 자동 생성</small></label>
<label class="f"><span class="f-l">자료 날짜</span><input name="file_date" value="<?= esc($v('file_date')) ?>" placeholder="YYYY-MM-DD" maxlength="20"></label>
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="is_primary" value="1"<?= $v('is_primary') ? ' checked' : '' ?>> 대표 카탈로그</label><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button></div>
</form>
<?php $this->endSection() ?>
