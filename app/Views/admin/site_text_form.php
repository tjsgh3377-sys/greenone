<?php
/**
 * 페이지 문구 수정
 * @var string $lang @var string $section @var array $sections [section => 이름] @var array $texts [key => value] @var array $other 다른 언어 [key => value]
 */
$this->extend('admin/layout');
$this->section('content');
$st = \App\Controllers\Admin\SiteText::class;
$langs      = $st::LANGS;
$other_name = $langs[$lang === 'ko' ? 'en' : 'ko'];
$url        = static fn (string $l, string $s) => site_url('admin/site-texts') . '?' . http_build_query(['lang' => $l, 'section' => $s]);
$short      = static fn (string $key) => ($p = strpos($key, '.')) === false ? $key : substr($key, $p + 1);
$ref        = static function (mixed $value) use ($other_name): string {
    if ($value === null || $value === '' || $value === []) {
        return '';
    }
    if (is_array($value)) {
        $value = implode(' / ', array_map(static fn ($x) => is_array($x) ? implode(' · ', array_filter($x, 'is_scalar')) : (string) $x, $value));
    }

    return '<small class="hint">' . esc($other_name) . ': ' . esc(mb_strimwidth((string) $value, 0, 160, '…')) . '</small>';
};
?>
<div class="head"><div><h1>페이지 문구</h1><p class="muted">홈페이지 각 페이지의 제목·설명 문구입니다. {email} 처럼 중괄호로 된 부분은 자동으로 바뀌는 값이니 그대로 두세요.</p></div><a class="btn ghost" href="<?= esc(base_url($lang . '/') . '?preview=1') ?>" target="_blank" rel="noopener">홈페이지에서 보기</a></div>
<nav class="tabs-inline" aria-label="언어"><?php foreach ($langs as $l => $label): ?><a href="<?= esc($url($l, $section)) ?>"<?= $l === $lang ? ' class="on"' : '' ?>><?= esc($label) ?></a><?php endforeach ?></nav>
<nav class="tabs-inline tabs-sub" aria-label="구역"><?php foreach ($sections as $s => $label): ?><a href="<?= esc($url($lang, $s)) ?>"<?= $s === $section ? ' class="on"' : '' ?>><?= esc($label) ?></a><?php endforeach ?></nav>
<form class="card form" action="<?= esc(site_url('admin/site-texts/update')) ?>" method="post">
<?= csrf_field() ?>
<input type="hidden" name="lang" value="<?= esc($lang) ?>">
<input type="hidden" name="section" value="<?= esc($section) ?>">
<h2><?= esc($langs[$lang]) ?> · <?= esc($sections[$section] ?? $section) ?></h2>
<?php if ($section === 'nav'): ?><p class="flash ok">메뉴 이름(회사소개, 제품소개 등)은 [메뉴 관리]에서 정한 이름이 우선 적용됩니다. 여기서는 메뉴에 없는 문구(본문 바로가기, 제품 문의 버튼 등)를 고치세요.</p><?php endif ?>
<?php if ($section === 'spec'): ?><p class="muted">제품 사양표의 기본 항목 이름입니다. 모델별로 ‘직접 입력’한 항목 이름은 각 모델 화면에서 고칩니다.</p><?php endif ?>
<?php if (! $texts): ?><p class="muted">이 구역에는 문구가 없습니다.</p><?php endif ?>
<?php foreach ($texts as $key => $value):
    $kind  = $st::kind($value);
    $name  = 't[' . $key . ']';
    $label = '<span class="f-l">' . esc($short($key)) . ' <code class="muted">' . esc($key) . '</code></span>';
    if ($kind === 'text'):
        $text = (string) $value;
        if (mb_strlen($text) > 80 || str_contains($text, "\n")): ?>
<label class="f"><?= $label ?><textarea name="<?= esc($name) ?>" rows="3"><?= esc($text) ?></textarea><?= $ref($other[$key] ?? null) ?></label>
<?php else: ?>
<label class="f"><?= $label ?><input name="<?= esc($name) ?>" value="<?= esc($text) ?>"><?= $ref($other[$key] ?? null) ?></label>
<?php endif;
    elseif ($kind === 'lines'): ?>
<label class="f"><?= $label ?><textarea name="<?= esc($name) ?>" rows="<?= max(3, count($value) + 1) ?>"><?= esc(array_to_lines($value)) ?></textarea><small class="hint">한 줄에 하나씩 입력합니다.</small><?= $ref($other[$key] ?? null) ?></label>
<?php elseif ($kind === 'items'):
        $fields = $st::itemFields($value);
        $long   = [];
        foreach ($fields as $f) {
            foreach ($value as $it) {
                if (mb_strlen((string) ($it[$f] ?? '')) > 60) {
                    $long[$f] = true;
                }
            }
        }
        $item_row = static function (string $i, array $it) use ($fields, $long, $name): string {
            $h = '<div class="rep-row">';
            foreach ($fields as $f) {
                $n = esc($name . '[' . $i . '][' . $f . ']');
                $h .= '<label class="f"><span class="f-l">' . esc($f) . '</span>'
                    . (isset($long[$f]) ? '<textarea name="' . $n . '" rows="2">' . esc((string) ($it[$f] ?? '')) . '</textarea>' : '<input name="' . $n . '" value="' . esc((string) ($it[$f] ?? '')) . '">')
                    . '</label>';
            }

            return $h . '<div class="rep-btns"><button class="btn sm" type="button" data-rep-up aria-label="위로">↑</button><button class="btn sm" type="button" data-rep-down aria-label="아래로">↓</button><button class="btn sm danger" type="button" data-rep-del>삭제</button></div></div>';
        }; ?>
<fieldset data-repeater><legend><?= esc($short($key)) ?> <code class="muted"><?= esc($key) ?></code></legend>
<input type="hidden" name="<?= esc($name) ?>" value="">
<div class="rep-list"><?php foreach ($value as $i => $it): ?><?= $item_row((string) $i, (array) $it) ?><?php endforeach ?></div>
<template><?= $item_row('__i__', []) ?></template>
<p class="btn-row"><button class="btn sm" type="button" data-rep-add>+ 항목 추가</button></p>
<?= $ref($other[$key] ?? null) ?>
</fieldset>
<?php else: ?>
<div class="f"><?= $label ?><p class="muted">이 문구는 형식이 복잡해 여기서 수정할 수 없습니다.</p></div>
<?php endif; endforeach ?>
<?php if ($texts): ?><div class="actions"><button class="btn primary" type="submit">저장</button></div><?php endif ?>
</form>
<?php $this->endSection() ?>
