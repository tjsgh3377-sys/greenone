<?php
/**
 * 회사 정보 · 메인 설정
 * @var array $company [키 => 값] @var array $extra_keys @var bool $show_notes @var array $sections @var array $hero @var array $home_images
 */
$this->extend('admin/layout');
$this->section('content');
$setting = \App\Controllers\Admin\Setting::class;
$c       = static fn (string $k) => old('company_' . $k, is_scalar($company[$k] ?? null) ? (string) $company[$k] : '');
$picked  = old('home_sections');
?>
<div class="head"><div><h1>회사 정보 · 메인 설정</h1><p class="muted">홈페이지 하단 · 오시는 길 · 문의하기 · 메인 화면에 쓰이는 정보입니다.</p></div><a class="btn ghost" href="<?= esc(base_url('ko/') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a></div>
<form class="card form" action="<?= esc(site_url('admin/settings/update')) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<fieldset><legend>회사 정보</legend>
<div class="grid2">
<?php foreach ($setting::COMPANY as $key => [$label, $max, $multi]): ?>
<label class="f"><span class="f-l"><?= esc($label) ?></span><?php if ($multi): ?><textarea name="<?= esc('company_' . $key) ?>" rows="2" maxlength="<?= (int) $max ?>"><?= esc($c($key)) ?></textarea><?php else: ?><input name="<?= esc('company_' . $key) ?>" value="<?= esc($c($key)) ?>" maxlength="<?= (int) $max ?>"<?= $key === 'email' ? ' type="email"' : '' ?>><?php endif ?></label>
<?php endforeach ?>
</div>
<div class="f"><span class="f-l">카탈로그 파일 (기본값)</span><p class="muted"><?= esc((string) ($company['catalogFile'] ?? '')) ?: '없음' ?> — 카탈로그 다운로드 버튼은 [자료실]의 ‘대표 카탈로그’ 파일을 먼저 사용합니다.</p></div>
<?php foreach ($extra_keys as $key): ?><div class="f"><span class="f-l"><?= esc($key) ?> (참고)</span><p class="muted"><?= esc(is_scalar($company[$key] ?? null) ? (string) $company[$key] : json_encode($company[$key] ?? null, JSON_UNESCAPED_UNICODE)) ?></p></div><?php endforeach ?>
</fieldset>

<fieldset><legend>메인 화면 구역</legend>
<p class="muted">체크한 구역만 메인 화면에 표시됩니다.</p>
<div class="checks"><?php foreach ($setting::HOME_SECTIONS as $key => $label): ?><label class="check"><input type="checkbox" name="home_sections[]" value="<?= esc($key) ?>"<?= (is_array($picked) ? in_array($key, $picked, true) : ($sections[$key] ?? true)) ? ' checked' : '' ?>> <?= esc($label) ?></label><?php endforeach ?></div>
</fieldset>

<fieldset><legend>이미지</legend>
<?= view('admin/partials/image_field', ['name' => 'hero_image', 'src' => $hero['src900'] ?? ($hero['src'] ?? null), 'label' => '메인 첫 화면 큰 이미지', 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 가로 2000px 이상 권장. PC용(2000px)·모바일용(900px) 웹 이미지가 자동으로 만들어집니다.']) ?>
<?php foreach ($setting::HOME_IMAGES as $key => $label): ?>
<?= view('admin/partials/image_field', ['name' => 'home_image_' . $key, 'src' => $home_images[$key]['src'] ?? null, 'label' => $label, 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 긴 변 1600px 웹용(WebP)으로 자동 변환됩니다.']) ?>
<?php endforeach ?>
</fieldset>

<fieldset><legend>기타</legend>
<div class="checks"><label class="check"><input type="checkbox" name="show_verification_notes" value="1"<?= old('show_verification_notes', $show_notes ? '1' : '') ? ' checked' : '' ?>> 확인 필요 안내 표시</label></div>
<small class="hint">켜 두면 카탈로그 표기 확인이 필요한 제품·모델(확인 상태 ‘확인 필요’)에 ‘표기 확인 중’ 안내가 나옵니다. 그린원 확인이 끝나면 끄세요.</small>
</fieldset>
<div class="actions"><button class="btn primary" type="submit">저장</button></div>
</form>
<?php $this->endSection() ?>
