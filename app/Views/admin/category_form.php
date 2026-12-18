<?php
/**
 * 카테고리 등록/수정 (+ 세부 분류 관리)
 * @var array|null $row @var array $subcategories
 */
$this->extend('admin/layout');
$this->section('content');
$is_new = $row === null;
$v      = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
?>
<div class="head"><div><h1><?= $is_new ? '카테고리 등록' : '카테고리 수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= esc($row['name_ko']) ?></p><?php endif ?></div>
<p class="btn-row"><?php if (! $is_new): ?><a class="btn ghost" href="<?= esc(base_url('ko/' . $row['slug']) . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><?php endif ?><a class="btn ghost" href="<?= esc(site_url('admin/categories')) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/categories/store' : 'admin/categories/update/' . $row['id'])) ?>" method="post">
<?= csrf_field() ?>
<div class="grid3">
<label class="f"><span class="f-l">이름 (국문) *</span><input name="name_ko" value="<?= esc($v('name_ko')) ?>" required maxlength="100"></label>
<label class="f"><span class="f-l">이름 (영문)</span><input name="name_en" value="<?= esc($v('name_en')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">식별자 (영문) *</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="60" placeholder="예: road-stud"><small class="hint">홈페이지 주소 /ko/식별자 에 사용. 비우면 영문 이름으로 만듭니다.</small></label>
</div>
<div class="grid2">
<label class="f"><span class="f-l">상단 작은 제목 (eyebrow)</span><input name="eyebrow" value="<?= esc($v('eyebrow')) ?>" maxlength="100" placeholder="예: ROAD STUD"></label>
<span></span>
<label class="f"><span class="f-l">소개 문구 (국문)</span><textarea name="lead_ko"><?= esc($v('lead_ko')) ?></textarea></label>
<label class="f"><span class="f-l">소개 문구 (영문)</span><textarea name="lead_en"><?= esc($v('lead_en')) ?></textarea></label>
</div>
<fieldset><legend>검색(SEO)</legend>
<div class="grid2">
<label class="f"><span class="f-l">검색 제목 (국문)</span><input name="seo_title_ko" value="<?= esc($v('seo_title_ko')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">검색 제목 (영문)</span><input name="seo_title_en" value="<?= esc($v('seo_title_en')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">검색 설명 (국문)</span><textarea name="seo_desc_ko" rows="3"><?= esc($v('seo_desc_ko')) ?></textarea></label>
<label class="f"><span class="f-l">검색 설명 (영문)</span><textarea name="seo_desc_en" rows="3"><?= esc($v('seo_desc_en')) ?></textarea></label>
</div>
</fieldset>
<div class="grid3">
<label class="f"><span class="f-l">제품 카드 위 작은 글씨</span><select name="card_label"><?php foreach (\App\Controllers\Admin\Category::CARD_LABELS as $k => $label): ?><option value="<?= esc($k) ?>"<?= $v('card_label', 'category') === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">한 줄에 보일 제품 수 (PC)</span><select name="grid_columns"><?php foreach ([3, 4] as $n): ?><option value="<?= $n ?>"<?= (int) $v('grid_columns', 3) === $n ? ' selected' : '' ?>><?= $n ?>개</option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="show_power_filter" value="1"<?= $v('show_power_filter') ? ' checked' : '' ?>> 전원 방식 필터 표시</label><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/categories')) ?>">목록</a></div>
</form>

<?php if (! $is_new): ?>
<section class="card">
<h2>세부 분류</h2>
<p class="muted">제품군을 묶는 하위 분류입니다(예: 배터리형, 태양광형). 행마다 따로 저장합니다.</p>
<div class="row-list">
<div class="row-head"><span>식별자 (영문)</span><span>이름 (국문)</span><span>이름 (영문)</span><span>순서</span><span></span></div>
<?php foreach ($subcategories as $s): ?>
<div class="row-item"><form class="row-form" action="<?= esc(site_url('admin/subcategories/update/' . $s['id'])) ?>" method="post"><?= csrf_field() ?>
<input name="slug" value="<?= esc($s['slug']) ?>" maxlength="60" required aria-label="식별자">
<input name="name_ko" value="<?= esc($s['name_ko']) ?>" maxlength="100" required aria-label="이름 (국문)">
<input name="name_en" value="<?= esc($s['name_en']) ?>" maxlength="100" aria-label="이름 (영문)">
<input type="number" name="sort_order" value="<?= (int) $s['sort_order'] ?>" min="0" aria-label="순서">
<button class="btn sm" type="submit">저장</button></form><?= view('admin/partials/delete_button', ['url' => site_url('admin/subcategories/delete/' . $s['id']), 'label' => $s['name_ko']]) ?></div>
<?php endforeach ?>
<div class="row-item"><form class="row-form" action="<?= esc(site_url('admin/subcategories/store')) ?>" method="post"><?= csrf_field() ?>
<input type="hidden" name="category_id" value="<?= (int) $row['id'] ?>">
<input name="slug" maxlength="60" required placeholder="새 식별자" aria-label="새 세부 분류 식별자">
<input name="name_ko" maxlength="100" required placeholder="새 이름 (국문)" aria-label="새 세부 분류 이름 (국문)">
<input name="name_en" maxlength="100" placeholder="이름 (영문)" aria-label="새 세부 분류 이름 (영문)">
<input type="number" name="sort_order" value="<?= count($subcategories) + 1 ?>" min="0" aria-label="순서">
<button class="btn sm primary" type="submit">+ 추가</button></form></div>
</div>
</section>
<?php endif ?>
<?php $this->endSection() ?>
