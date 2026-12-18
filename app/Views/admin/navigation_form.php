<?php
/** 메뉴 추가/수정 @var array|null $row @var array $parents @var array $categories @var bool $has_children */
$this->extend('admin/layout');
$this->section('content');
$is_new = $row === null;
$v      = static fn (string $k, mixed $d = '') => old($k, $row[$k] ?? $d);
?>
<div class="head"><div><h1><?= $is_new ? '메뉴 추가' : '메뉴 수정' ?></h1><?php if (! $is_new): ?><p class="muted"><?= esc($row['label_ko'] ?: $row['item_key']) ?></p><?php endif ?></div>
<p class="btn-row"><a class="btn ghost" href="<?= esc(base_url('ko/') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a><a class="btn ghost" href="<?= esc(site_url('admin/navigation')) ?>">목록</a></p></div>
<form class="card form" action="<?= esc(site_url($is_new ? 'admin/navigation/store' : 'admin/navigation/update/' . $row['id'])) ?>" method="post">
<?= csrf_field() ?>
<div class="grid3">
<label class="f"><span class="f-l">위치</span><select name="parent_id"<?= $has_children ? ' disabled' : '' ?>><option value="0">상위 메뉴</option><?php foreach ($parents as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (int) $v('parent_id', 0) === $p['id'] ? ' selected' : '' ?>><?= esc(($p['label_ko'] ?: $p['item_key']) . ' 의 하위 메뉴') ?></option><?php endforeach ?></select>
<?php if ($has_children): ?><input type="hidden" name="parent_id" value="0"><small class="hint">하위 메뉴가 있어 상위 메뉴로만 둘 수 있습니다.</small><?php endif ?></label>
<label class="f"><span class="f-l">메뉴 키 (영문) *</span><input name="item_key" value="<?= esc($v('item_key')) ?>" required maxlength="60" placeholder="예: about, roadStud"><small class="hint">영문·숫자·_ - 만. 페이지 문구의 nav.키 와 연결됩니다.</small></label>
<label class="f"><span class="f-l">링크</span><input name="href" value="<?= esc($v('href')) ?>" maxlength="255" placeholder="예: about.html"><small class="hint">홈페이지 안의 페이지는 about.html 처럼 입력. 하위 메뉴만 묶는 상위 메뉴는 비워 두면 첫 하위 메뉴로 연결됩니다.</small></label>
</div>
<div class="grid3">
<label class="f"><span class="f-l">메뉴 이름 (국문)</span><input name="label_ko" value="<?= esc($v('label_ko')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">메뉴 이름 (영문)</span><input name="label_en" value="<?= esc($v('label_en')) ?>" maxlength="100"></label>
<label class="f"><span class="f-l">제품 카테고리 연결</span><select name="category_id"><option value="">연결 안 함</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $v('category_id') === $c['id'] ? ' selected' : '' ?>><?= esc($c['name_ko']) ?></option><?php endforeach ?></select><small class="hint">연결하면 메뉴 이름과 링크가 카테고리를 따르고, 카테고리가 비공개이면 메뉴도 숨겨집니다.</small></label>
</div>
<div class="grid3">
<label class="f"><span class="f-l">정렬 순서</span><input type="number" name="sort_order" value="<?= esc((string) $v('sort_order', 0)) ?>" min="0"></label>
</div>
<div class="checks"><label class="check"><input type="checkbox" name="visible" value="1"<?= $v('visible', 1) ? ' checked' : '' ?>> 메뉴에 표시</label></div>
<div class="actions"><button class="btn primary" type="submit">저장</button><a class="btn ghost" href="<?= esc(site_url('admin/navigation')) ?>">목록</a></div>
</form>
<?php $this->endSection() ?>
