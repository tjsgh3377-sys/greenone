<?php
/** 인증서 · 지식재산권 등록/수정 @var array|null $row @var string $kind (cert|ip) */
$this->extend('admin/layout');
$this->section('content');
$is_new = $row === null;
$v      = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
$kinds  = \App\Controllers\Admin\Certificate::KINDS;
$list   = site_url('admin/certificates') . '?kind=' . $kind;
?>
<div class="head"><div><h1><?= esc($kinds[$kind]) ?> <?= $is_new ? '등록' : '수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= esc($row['name_ko']) ?></p><?php endif ?></div>
<p class="btn-row"><?php if (! $is_new): ?><a class="btn ghost" href="<?= esc(base_url('ko/certificates') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><?php endif ?><a class="btn ghost" href="<?= esc($list) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/certificates/store' : 'admin/certificates/update/' . $row['id'])) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<input type="hidden" name="kind" value="<?= esc($kind) ?>">
<div class="grid3">
<label class="f"><span class="f-l">이름 (국문) *</span><input name="name_ko" value="<?= esc($v('name_ko')) ?>" required maxlength="200"></label>
<label class="f"><span class="f-l">이름 (영문)</span><input name="name_en" value="<?= esc($v('name_en')) ?>" maxlength="200"></label>
<?php if ($kind === 'ip'): ?>
<label class="f"><span class="f-l">종류</span><select name="doc_type"><?php foreach (\App\Controllers\Admin\Certificate::IP_TYPES as $k => $label): ?><option value="<?= esc($k) ?>"<?= $v('doc_type', 'patent') === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
<?php else: ?>
<label class="f"><span class="f-l">종류</span><input value="인증서" disabled><input type="hidden" name="doc_type" value="certificate"></label>
<?php endif ?>
</div>
<?= view('admin/partials/image_field', ['name' => 'image', 'src' => $is_new ? null : $row['image'], 'label' => '이미지' . ($is_new ? ' *' : ''), 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 긴 변 1400px 웹용(WebP)으로 자동 변환됩니다.' . ($is_new ? '' : ' 새 파일을 선택하면 교체됩니다.')]) ?>
<?php if ($kind === 'cert'): ?>
<fieldset><legend>인증서 정보</legend><div class="grid2">
<label class="f"><span class="f-l">발급기관</span><input name="issuer" value="<?= esc($v('issuer')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">인증 보유자</span><input name="holder" value="<?= esc($v('holder')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">발급일</span><input name="issue_date" value="<?= esc($v('issue_date')) ?>" maxlength="20" placeholder="YYYY-MM-DD"></label>
<label class="f"><span class="f-l">유효기간</span><input name="valid_until" value="<?= esc($v('valid_until')) ?>" maxlength="20" placeholder="YYYY-MM-DD"></label>
</div></fieldset>
<?php else: ?>
<fieldset><legend>지식재산권 정보</legend><div class="grid2">
<label class="f"><span class="f-l">등록번호</span><input name="reg_no" value="<?= esc($v('reg_no')) ?>" maxlength="50"></label>
<label class="f"><span class="f-l">출원번호</span><input name="app_no" value="<?= esc($v('app_no')) ?>" maxlength="50"></label>
<label class="f"><span class="f-l">등록일</span><input name="reg_date" value="<?= esc($v('reg_date')) ?>" maxlength="20" placeholder="YYYY-MM-DD"></label>
<label class="f"><span class="f-l">출원일</span><input name="app_date" value="<?= esc($v('app_date')) ?>" maxlength="20" placeholder="YYYY-MM-DD"></label>
<label class="f"><span class="f-l">권리자</span><input name="owner" value="<?= esc($v('owner')) ?>" maxlength="100"></label>
</div></fieldset>
<?php endif ?>
<div class="grid2">
<label class="f"><span class="f-l">설명 (국문)</span><textarea name="desc_ko" rows="3"><?= esc($v('desc_ko')) ?></textarea></label>
<label class="f"><span class="f-l">설명 (영문)</span><textarea name="desc_en" rows="3"><?= esc($v('desc_en')) ?></textarea></label>
</div>
<div class="grid3">
<label class="f"><span class="f-l">식별자 (영문)</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="80"><small class="hint">비우면 자동 생성. 이미지 파일명에도 사용됩니다.</small></label>
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc($list) ?>">목록</a></div>
</form>
<?php $this->endSection() ?>
