<?php
/**
 * 설치사례 등록/수정
 * @var array|null $row @var array $categories @var array $scenes @var array $groups @var int $default_category @var int $default_scene
 */
$this->extend('admin/layout');
$this->section('content');
$is_new    = $row === null;
$v         = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
$cat_names = array_column($categories, 'name_ko', 'id');

// 관련 제품군: 선택된 것을 저장된 순서대로 먼저
$picked    = (array) (old('related_group_ids') ?? ($row['related_group_ids'] ?? []));
$group_map = array_column($groups, null, 'slug');
$ordered   = [];
foreach ($picked as $slug) {
    if (isset($group_map[$slug])) {
        $ordered[$slug] = $group_map[$slug];
    }
}
$ordered += $group_map;
?>
<div class="head"><div><h1><?= $is_new ? '설치사례 등록' : '설치사례 수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= esc($row['slug']) ?></p><?php endif ?></div>
<p class="btn-row"><?php if (! $is_new): ?><a class="btn ghost" href="<?= esc(base_url('ko/applications') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><?php endif ?><a class="btn ghost" href="<?= esc(site_url('admin/installations')) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/installations/store' : 'admin/installations/update/' . $row['id'])) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="grid3">
<label class="f"><span class="f-l">카테고리 *</span><select name="category_id" required><option value="">선택</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $v('category_id', $default_category) === $c['id'] ? ' selected' : '' ?>><?= esc($c['name_ko']) ?></option><?php endforeach ?></select></label>
<label class="f"><span class="f-l">설치 유형</span><select name="scene_id"><option value="">없음</option><?php foreach ($scenes as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $v('scene_id', $default_scene) === $s['id'] ? ' selected' : '' ?>><?= esc(($cat_names[$s['category_id']] ?? '') . ' › ' . $s['name_ko']) ?></option><?php endforeach ?></select><small class="hint">유형은 [설치사례 유형] 메뉴에서 관리합니다.</small></label>
<label class="f"><span class="f-l">식별자 (영문)</span><input name="slug" value="<?= esc($v('slug')) ?>" maxlength="60" placeholder="예: p10-1"><small class="hint">비우면 자동 생성. 이미지 파일명에도 사용됩니다.</small></label>
</div>
<?= view('admin/partials/image_field', ['name' => 'image', 'src' => $is_new ? null : ($row['thumb'] ?: $row['image']), 'label' => '사진' . ($is_new ? ' *' : ''), 'hint' => 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 웹용(WebP, 긴 변 1800px)과 목록용 작은 사진이 자동으로 만들어집니다.' . ($is_new ? '' : ' 새 파일을 선택하면 교체됩니다.')]) ?>
<div class="grid2">
<label class="f"><span class="f-l">대체 텍스트 (국문)</span><input name="alt_ko" value="<?= esc($v('alt_ko')) ?>" maxlength="255"><small class="hint">사진을 볼 수 없는 사람을 위한 설명입니다.</small></label>
<label class="f"><span class="f-l">대체 텍스트 (영문)</span><input name="alt_en" value="<?= esc($v('alt_en')) ?>" maxlength="255"></label>
<label class="f"><span class="f-l">제목 (국문)</span><input name="title_ko" value="<?= esc($v('title_ko')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">제목 (영문)</span><input name="title_en" value="<?= esc($v('title_en')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">설명 (국문)</span><textarea name="desc_ko" rows="3"><?= esc($v('desc_ko')) ?></textarea></label>
<label class="f"><span class="f-l">설명 (영문)</span><textarea name="desc_en" rows="3"><?= esc($v('desc_en')) ?></textarea></label>
</div>
<div class="grid3">
<label class="f"><span class="f-l">지역</span><input name="region" value="<?= esc($v('region')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">사업명</span><input name="project" value="<?= esc($v('project')) ?>" maxlength="200"></label>
<label class="f"><span class="f-l">발주처</span><input name="client" value="<?= esc($v('client')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">설치 모델</span><input name="model" value="<?= esc($v('model')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">시공 시기</span><input name="work_date" value="<?= esc($v('work_date')) ?>" maxlength="20" placeholder="예: 2026-05"></label>
<label class="f"><span class="f-l">카탈로그 쪽 번호</span><input name="source_catalog_page" value="<?= esc($v('source_catalog_page')) ?>" maxlength="20"></label>
</div>
<fieldset><legend>관련 제품군</legend>
<p class="muted">설치사례 페이지에서 이 사진과 함께 안내할 제품입니다.</p>
<div class="checks checks-cols"><?php foreach ($ordered as $slug => $g): ?><label class="check"><input type="checkbox" name="related_group_ids[]" value="<?= esc($slug) ?>"<?= in_array($slug, $picked, true) ? ' checked' : '' ?>> <?= esc($g['name_ko']) ?> <span class="muted"><?= esc($cat_names[$g['category_id']] ?? '') ?></span></label><?php endforeach ?></div>
</fieldset>
<div class="grid3">
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="published" value="1"<?= $v('published', 1) ? ' checked' : '' ?>> 홈페이지에 공개</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/installations')) ?>">목록</a></div>
</form>
<?php $this->endSection() ?>
