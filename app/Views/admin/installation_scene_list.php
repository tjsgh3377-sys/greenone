<?php
/**
 * 설치사례 유형 — 행마다 바로 수정
 * @var array $rows @var array $categories @var array $groups @var array $counts [scene_id => 설치사례 수]
 */
$this->extend('admin/layout');
$this->section('content');
$cat_names = array_column($categories, 'name_ko', 'id');
$group_map = array_column($groups, null, 'slug');

/** 행 하나 (수정 또는 추가) */
$scene_form = static function (?array $s, int $next_order = 0) use ($categories, $group_map, $cat_names): string {
    $picked  = (array) ($s['related_group_ids'] ?? []);
    $ordered = [];
    foreach ($picked as $slug) {
        if (isset($group_map[$slug])) {
            $ordered[$slug] = $group_map[$slug];
        }
    }
    $ordered += $group_map;
    $cats = '<option value="">선택</option>';
    foreach ($categories as $c) {
        $cats .= '<option value="' . (int) $c['id'] . '"' . ((int) ($s['category_id'] ?? 0) === $c['id'] ? ' selected' : '') . '>' . esc($c['name_ko']) . '</option>';
    }
    $opts = '';
    foreach ($ordered as $slug => $g) {
        $opts .= '<option value="' . esc($slug) . '"' . (in_array($slug, $picked, true) ? ' selected' : '') . '>' . esc($g['name_ko'] . ' (' . ($cat_names[$g['category_id']] ?? '') . ')') . '</option>';
    }
    $action = $s === null ? site_url('admin/installation-scenes/store') : site_url('admin/installation-scenes/update/' . $s['id']);

    return '<form class="scene-form" action="' . esc($action) . '" method="post">' . csrf_field()
        . '<label class="f"><span class="f-l">식별자 (영문) *</span><input name="slug" value="' . esc((string) ($s['slug'] ?? '')) . '" maxlength="60" required></label>'
        . '<label class="f"><span class="f-l">이름 (국문) *</span><input name="name_ko" value="' . esc((string) ($s['name_ko'] ?? '')) . '" maxlength="100" required></label>'
        . '<label class="f"><span class="f-l">이름 (영문)</span><input name="name_en" value="' . esc((string) ($s['name_en'] ?? '')) . '" maxlength="100"></label>'
        . '<label class="f"><span class="f-l">카테고리 *</span><select name="category_id" required>' . $cats . '</select></label>'
        . '<label class="f"><span class="f-l">순서</span><input type="number" name="sort_order" value="' . (int) ($s['sort_order'] ?? $next_order) . '" min="0"></label>'
        . '<label class="f scene-groups"><span class="f-l">관련 제품군 <small class="muted">(Ctrl/⌘ 누른 채 클릭으로 여러 개 선택)</small></span><select name="related_group_ids[]" multiple size="5">' . $opts . '</select></label>'
        . '<div class="btn-row"><button class="btn sm' . ($s === null ? ' primary' : '') . '" type="submit">' . ($s === null ? '+ 추가' : '저장') . '</button></div>'
        . '</form>';
};
?>
<div class="head"><div><h1>설치사례 유형</h1><p class="muted">설치사례 페이지의 분류(예: 횡단보도, 교량)입니다. 행마다 따로 저장합니다. 설치사례가 연결된 유형은 삭제할 수 없습니다.</p></div><a class="btn ghost" href="<?= esc(base_url('ko/applications') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a></div>
<?php if (! $rows): ?><section class="card"><p class="muted">등록된 유형이 없습니다.</p></section><?php endif ?>
<?php foreach ($rows as $s): ?>
<section class="card scene-card">
<div class="scene-meta"><b><?= esc($s['name_ko']) ?></b> <span class="muted"><?= esc($cat_names[$s['category_id']] ?? '') ?> · 설치사례 <a href="<?= esc(site_url('admin/installations') . '?scene=' . $s['id']) ?>"><?= (int) ($counts[$s['id']] ?? 0) ?>건</a></span>
<?= view('admin/partials/delete_button', ['url' => site_url('admin/installation-scenes/delete/' . $s['id']), 'label' => $s['name_ko']]) ?></div>
<?= $scene_form($s) ?>
</section>
<?php endforeach ?>
<section class="card scene-card">
<h2>+ 새 유형 추가</h2>
<?= $scene_form(null, count($rows) + 1) ?>
</section>
<?php $this->endSection() ?>
