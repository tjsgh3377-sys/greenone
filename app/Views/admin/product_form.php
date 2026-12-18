<?php
/**
 * 모델(규격) 등록/수정
 * @var array $group @var array|null $row @var array $images @var array $power_types @var array $led_names
 */
$this->extend('admin/layout');
$this->section('content');
$is_new  = $row === null;
$v       = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
$verify  = \App\Controllers\Admin\ProductGroup::VERIFY;
$keys    = \App\Controllers\Admin\Product::SPEC_KEYS;
$leds    = (array) (old('led_colors') ?? ($row['led_colors'] ?? []));
$specs   = old('specs') ?? ($row['specifications'] ?? null);
if ($specs === null) { // 새 모델: 기본 사양 항목을 미리 채워 둔다
    $specs = array_map(static fn ($k) => ['key' => $k], ['lightingDevice', 'powerSupply', 'materials', 'size', 'lightingMethod']);
}
$spec_row = static function (string $i, array $s) use ($keys): string {
    $n   = static fn (string $f) => esc('specs[' . $i . '][' . $f . ']');
    $val = static fn (string $f) => esc((string) ($s[$f] ?? ''));
    $opt = '';
    foreach ($keys as $k => $label) {
        $opt .= '<option value="' . esc($k) . '"' . ((string) ($s['key'] ?? '') === $k ? ' selected' : '') . '>' . esc($label) . '</option>';
    }

    return '<div class="rep-row spec-row">'
        . '<label class="f"><span class="f-l">항목</span><select name="' . $n('key') . '">' . $opt . '</select></label>'
        . '<label class="f"><span class="f-l">항목 이름 (국문, 직접 입력 시)</span><input name="' . $n('labelKo') . '" value="' . $val('labelKo') . '" maxlength="100"></label>'
        . '<label class="f"><span class="f-l">항목 이름 (영문)</span><input name="' . $n('labelEn') . '" value="' . $val('labelEn') . '" maxlength="100"></label>'
        . '<label class="f"><span class="f-l">내용 (국문)</span><input name="' . $n('ko') . '" value="' . $val('ko') . '" maxlength="500"></label>'
        . '<label class="f"><span class="f-l">내용 (영문)</span><input name="' . $n('en') . '" value="' . $val('en') . '" maxlength="500"></label>'
        . '<label class="check"><input type="checkbox" name="' . $n('hidden') . '" value="1"' . (! empty($s['hidden']) ? ' checked' : '') . '> 숨김</label>'
        . '<div class="rep-btns"><button class="btn sm" type="button" data-rep-up aria-label="위로">↑</button><button class="btn sm" type="button" data-rep-down aria-label="아래로">↓</button><button class="btn sm danger" type="button" data-rep-del>삭제</button></div>'
        . '</div>';
};
?>
<div class="head"><div><h1><?= $is_new ? '모델 추가' : '모델 수정' ?></h1><p class="muted">제품군: <a href="<?= esc(site_url('admin/product-groups/edit/' . $group['id'])) ?>"><?= esc($group['name_ko']) ?></a><?= ! empty($group['deleted_at']) ? ' <span class="badge hidden-item">삭제된 제품군</span>' : '' ?></p></div>
<p class="btn-row"><a class="btn ghost" href="<?= esc(base_url('ko/products/' . $group['slug']) . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><a class="btn ghost" href="<?= esc(site_url('admin/product-groups/edit/' . $group['id'])) ?>">제품군으로</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/products/store' : 'admin/products/update/' . $row['id'])) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
<div class="grid3">
<label class="f"><span class="f-l">모델명 *</span><input name="model" value="<?= esc($v('model')) ?>" required maxlength="100" placeholder="예: HOR-138WB"></label>
<label class="f"><span class="f-l">식별자 (영문)</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="80" placeholder="예: hor-138wb"><small class="hint">비우면 모델명으로 만듭니다. 이미지 파일명에도 사용됩니다.</small></label>
<label class="f"><span class="f-l">전원 방식</span><select name="power_type"><?php foreach ($power_types as $k => $p): ?><option value="<?= esc($k) ?>"<?= $v('power_type', 'unconfirmed') === $k ? ' selected' : '' ?>><?= esc(($p['ko'] ?? $k) . ' / ' . ($p['en'] ?? '')) ?></option><?php endforeach ?></select></label>
</div>
<div class="grid2">
<label class="f"><span class="f-l">모델 이름 (국문)</span><input name="name_ko" value="<?= esc($v('name_ko')) ?>" maxlength="200" placeholder="<?= esc($group['name_ko']) ?>"><small class="hint">비우면 제품군 이름을 사용합니다.</small></label>
<label class="f"><span class="f-l">모델 이름 (영문)</span><input name="name_en" value="<?= esc($v('name_en')) ?>" maxlength="200" placeholder="<?= esc($group['name_en']) ?>"><small class="hint">비우면 제품군 이름을 사용합니다.</small></label>
</div>
<div class="f"><span class="f-l">LED 색상</span><div class="checks"><?php foreach ($led_names as $k => $c): ?><label class="check"><input type="checkbox" name="led_colors[]" value="<?= esc((string) $k) ?>"<?= in_array((string) $k, array_map('strval', $leds), true) ? ' checked' : '' ?>> <?= esc($c['ko'] ?? $k) ?></label><?php endforeach ?></div></div>
<div class="grid3">
<label class="f"><span class="f-l">나라장터 식별번호</span><input name="procurement_id" value="<?= esc($v('procurement_id')) ?>" maxlength="50"></label>
<label class="f"><span class="f-l">가격 (원)</span><input name="price" value="<?= esc((string) $v('price')) ?>" inputmode="numeric" maxlength="15"><small class="hint">내부 참고용, 홈페이지 비노출</small></label>
<label class="f"><span class="f-l">가격 기준</span><input name="price_basis" value="<?= esc($v('price_basis')) ?>" maxlength="200" placeholder="예: 납품하차도 기준 / 시공가능"><small class="hint">내부 참고용, 홈페이지 비노출</small></label>
</div>
<label class="f"><span class="f-l">가격 메모</span><input name="price_note" value="<?= esc($v('price_note')) ?>" maxlength="200"><small class="hint">내부 참고용, 홈페이지 비노출</small></label>

<fieldset data-repeater><legend>사양표</legend>
<p class="muted">위에서부터 순서대로 표시됩니다. 내용이 비어 있거나 ‘숨김’인 행은 홈페이지에 나오지 않습니다. 국문·영문 중 하나만 입력하면 다른 쪽에도 같은 내용이 표시됩니다.</p>
<div class="rep-list"><?php foreach (array_values((array) $specs) as $i => $s): ?><?= is_array($s) ? $spec_row((string) $i, $s) : '' ?><?php endforeach ?></div>
<template><?= $spec_row('__i__', ['key' => '']) ?></template>
<p class="btn-row"><button class="btn sm" type="button" data-rep-add>+ 사양 행 추가</button></p>
</fieldset>

<fieldset><legend>이미지</legend>
<?php if ($images): ?>
<div class="img-list"><?php foreach ($images as $im): ?><div class="img-item">
<div class="img-prev"><img src="<?= esc(base_url($im['src'])) ?>" alt="" loading="lazy"></div>
<div class="grid3">
<label class="f"><span class="f-l">대체 텍스트 (국문)</span><input name="images[<?= (int) $im['id'] ?>][alt_ko]" value="<?= esc(old('images.' . $im['id'] . '.alt_ko', $im['alt_ko'])) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">대체 텍스트 (영문)</span><input name="images[<?= (int) $im['id'] ?>][alt_en]" value="<?= esc(old('images.' . $im['id'] . '.alt_en', $im['alt_en'])) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">순서</span><input type="number" name="images[<?= (int) $im['id'] ?>][sort_order]" value="<?= esc((string) old('images.' . $im['id'] . '.sort_order', $im['sort_order'])) ?>" min="0"></label>
</div>
<button class="btn sm danger" type="submit" form="del-img-<?= (int) $im['id'] ?>">이미지 삭제</button>
</div><?php endforeach ?></div>
<?php else: ?><p class="muted">이미지가 없습니다. 이미지가 없으면 홈페이지에는 기본 로고 이미지가 표시됩니다.</p><?php endif ?>
<?= view('admin/partials/image_field', ['name' => 'image', 'src' => null, 'label' => '이미지 추가 (한 장)', 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 긴 변 1200px 웹용(WebP)으로 자동 변환되어 맨 뒤에 추가됩니다.']) ?>
<div class="grid2">
<label class="f"><span class="f-l">새 이미지 대체 텍스트 (국문)</span><input name="new_alt_ko" value="<?= esc(old('new_alt_ko', '')) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">새 이미지 대체 텍스트 (영문)</span><input name="new_alt_en" value="<?= esc(old('new_alt_en', '')) ?>" maxlength="255"></label>
</div>
</fieldset>

<div class="grid3">
<label class="f"><span class="f-l">확인 상태</span><select name="verification_status"><?php foreach ($verify as $k => $label): ?><option value="<?= esc($k) ?>"<?= $v('verification_status', 'verified') === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">카탈로그 쪽 번호</span><input name="source_catalog_page" value="<?= esc($v('source_catalog_page', $group['source_catalog_page'] ?? '')) ?>" maxlength="20"></label>
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/product-groups/edit/' . $group['id'])) ?>">제품군으로</a></div>
</form>
<?php foreach ($images as $im): ?><form id="del-img-<?= (int) $im['id'] ?>" class="vh" action="<?= esc(site_url('admin/product-images/delete/' . $im['id'])) ?>" method="post" data-confirm="이 이미지를 삭제할까요?"><?= csrf_field() ?></form><?php endforeach ?>
<?php $this->endSection() ?>
