<?php
/**
 * 제품군 등록/수정 (+ 소속 모델 목록)
 * @var array|null $row @var array $categories @var array $subcategories @var array $installations @var array $models @var array $power_types @var int $default_category
 */
$this->extend('admin/layout');
$this->section('content');
$is_new = $row === null;
$v      = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
$lines  = static fn (string $k) => old($k) ?? array_to_lines($row[$k] ?? []);
$cat_names = array_column($categories, 'name_ko', 'id');
$verify    = \App\Controllers\Admin\ProductGroup::VERIFY;

// 설치사례: 선택된 것을 저장된 순서대로 먼저, 나머지는 기본 순서
$picked   = (array) (old('installation_case_ids') ?? ($row['installation_case_ids'] ?? []));
$inst_map = array_column($installations, null, 'slug');
$ordered  = [];
foreach ($picked as $slug) {
    if (isset($inst_map[$slug])) {
        $ordered[$slug] = $inst_map[$slug];
    }
}
$ordered += $inst_map;
?>
<div class="head"><div><h1><?= $is_new ? '제품군 등록' : '제품군 수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= esc($row['name_ko']) ?></p><?php endif ?></div>
<p class="btn-row"><?php if (! $is_new): ?><a class="btn ghost" href="<?= esc(base_url('ko/products/' . $row['slug']) . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><?php endif ?><a class="btn ghost" href="<?= esc(site_url('admin/product-groups')) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/product-groups/store' : 'admin/product-groups/update/' . $row['id'])) ?>" method="post">
<?= csrf_field() ?>
<div class="grid3">
<label class="f"><span class="f-l">카테고리 *</span><select name="category_id" required><option value="">선택</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $v('category_id', $default_category) === $c['id'] ? ' selected' : '' ?>><?= esc($c['name_ko']) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">세부 분류</span><select name="subcategory_id"><option value="">없음</option><?php foreach ($subcategories as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $v('subcategory_id') === $s['id'] ? ' selected' : '' ?>><?= esc(($cat_names[$s['category_id']] ?? '?') . ' › ' . $s['name_ko']) ?></option><?php endforeach ?></select><small class="hint">선택한 카테고리에 속한 세부 분류만 저장됩니다.</small></label>
<label class="f"><span class="f-l">식별자 (영문) *</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="80" placeholder="예: rs-138-battery"><small class="hint">홈페이지 주소 /ko/products/식별자 에 사용. 비우면 영문 이름으로 만듭니다.</small></label>
</div>
<div class="grid2">
<label class="f"><span class="f-l">제품군 이름 (국문) *</span><input name="name_ko" value="<?= esc($v('name_ko')) ?>" required maxlength="200"></label>
<label class="f"><span class="f-l">제품군 이름 (영문)</span><input name="name_en" value="<?= esc($v('name_en')) ?>" maxlength="200"><small class="hint">비우면 국문 이름을 사용합니다.</small></label>
<label class="f"><span class="f-l">제품 특징 (국문)</span><textarea name="description_ko" rows="6"><?= esc($lines('description_ko')) ?></textarea><small class="hint">한 줄에 한 항목씩 입력합니다.</small></label>
<label class="f"><span class="f-l">제품 특징 (영문)</span><textarea name="description_en" rows="6"><?= esc($lines('description_en')) ?></textarea><small class="hint">한 줄에 한 항목씩 입력합니다.</small></label>
<label class="f"><span class="f-l">카탈로그 표기 LED 색상</span><textarea name="led_colors_catalog" rows="3"><?= esc($lines('led_colors_catalog')) ?></textarea><small class="hint">한 줄에 하나 (예: White). 카탈로그 원문 표기 참고용입니다.</small></label>
<label class="f"><span class="f-l">확인 필요 항목 번호</span><textarea name="issue_refs" rows="3"><?= esc($lines('issue_refs')) ?></textarea><small class="hint">한 줄에 하나 (예: C-01). docs/CATALOG_ISSUES.md 의 번호입니다.</small></label>
</div>
<div class="grid3">
<label class="f"><span class="f-l">확인 상태</span><select name="verification_status"><?php foreach ($verify as $k => $label): ?><option value="<?= esc($k) ?>"<?= $v('verification_status', 'verified') === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select><small class="hint">‘확인 필요’이면 홈페이지에 표기 확인 중 안내가 나올 수 있습니다.</small></label>
<label class="f"><span class="f-l">카탈로그 쪽 번호</span><input name="source_catalog_page" value="<?= esc($v('source_catalog_page')) ?>" maxlength="20" placeholder="예: 4"></label>
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<fieldset><legend>관련 설치사례 사진</legend>
<p class="muted">제품 상세페이지 하단에 보여 줄 설치사례를 고릅니다. 체크한 순서는 저장된 순서를 따르며, 새로 체크한 사진은 뒤에 붙습니다.</p>
<?php if (! $ordered): ?><p class="muted">등록된 설치사례가 없습니다.</p><?php else: ?>
<div class="pick-grid"><?php foreach ($ordered as $slug => $it): ?><label class="pick"><input type="checkbox" name="installation_case_ids[]" value="<?= esc($slug) ?>"<?= in_array($slug, $picked, true) ? ' checked' : '' ?>><?php if (($it['thumb'] ?: $it['image']) !== ''): ?><img src="<?= esc(base_url($it['thumb'] ?: $it['image'])) ?>" alt="" loading="lazy"><?php endif ?><span><?= esc($slug) ?></span></label><?php endforeach ?></div>
<?php endif ?>
</fieldset>
<div class="checks"><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/product-groups')) ?>">목록</a></div>
</form>

<?php if (! $is_new): ?>
<section class="card tbl-wrap">
<div class="head"><div><h2>모델 (규격)</h2><p class="muted">모델이 하나 이상 공개되어 있어야 제품군이 홈페이지에 나옵니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/products/create/' . $row['id'])) ?>">+ 모델 추가</a></div>
<?php if (! $models): ?><p class="muted">등록된 모델이 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>순서</th><th>모델명</th><th>나라장터 식별번호</th><th>전원 방식</th><th>상태</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($models as $m): ?><tr class="<?= $m['published'] ? '' : 'is-hidden' ?>"><td><?= (int) $m['sort_order'] ?></td><td><a href="<?= esc(site_url('admin/products/edit/' . $m['id'])) ?>"><?= esc($m['model']) ?></a></td><td><?= esc($m['procurement_id']) ?></td><td><?= esc($power_types[$m['power_type']]['ko'] ?? $m['power_type']) ?></td>
<td><?= $m['published'] ? '공개' : '<span class="badge hidden-item">비공개</span>' ?></td>
<td class="r"><a class="btn sm" href="<?= esc(site_url('admin/products/edit/' . $m['id'])) ?>">수정</a><?= view('admin/partials/delete_button', ['url' => site_url('admin/products/delete/' . $m['id']), 'label' => $m['model']]) ?></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<?php endif ?>
<?php $this->endSection() ?>
