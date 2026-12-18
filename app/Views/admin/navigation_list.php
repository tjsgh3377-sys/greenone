<?php
/** 메뉴 목록 (트리) @var array $rows @var array $categories */
$this->extend('admin/layout');
$this->section('content');
$cat_names = array_column($categories, 'name_ko', 'id');
$tops      = [];
$children  = [];
foreach ($rows as $r) {
    if ($r['parent_id'] === 0) {
        $tops[] = $r;
    } else {
        $children[$r['parent_id']][] = $r;
    }
}
$orphans = []; // 상위 메뉴가 지워진 하위 메뉴 (홈페이지에는 나오지 않음)
foreach ($children as $pid => $list) {
    if (! in_array($pid, array_column($tops, 'id'), true)) {
        array_push($orphans, ...$list);
    }
}

$line = static function (array $r, bool $child) use ($cat_names): string {
    return '<tr class="' . ($r['visible'] ? '' : 'is-hidden') . '"><td>' . (int) $r['sort_order'] . '</td>'
        . '<td class="' . ($child ? 'tree-child' : 'tree-top') . '"><a href="' . esc(site_url('admin/navigation/edit/' . $r['id'])) . '">' . ($r['category_id'] ? esc($cat_names[$r['category_id']] ?? '(삭제된 카테고리)') : esc($r['label_ko'] ?: $r['item_key'])) . '</a>'
        . ($r['category_id'] ? ' <span class="badge">카테고리 연결</span>' : '') . '</td>'
        . '<td class="muted">' . esc($r['item_key']) . '</td><td class="muted">' . esc($r['href']) . '</td>'
        . '<td>' . ($r['visible'] ? '표시' : '<span class="badge hidden-item">숨김</span>') . '</td>'
        . '<td class="r"><a class="btn sm" href="' . esc(site_url('admin/navigation/edit/' . $r['id'])) . '">수정</a>'
        . view('admin/partials/delete_button', ['url' => site_url('admin/navigation/delete/' . $r['id']), 'label' => $r['label_ko'] ?: $r['item_key']]) . '</td></tr>';
};
?>
<div class="head"><div><h1>메뉴 관리</h1><p class="muted">상단 메뉴 · 모바일 메뉴 · 푸터에 함께 쓰입니다. 정렬 순서가 작은 메뉴가 앞에 나옵니다. 카테고리를 연결한 메뉴는 카테고리 이름과 주소를 따릅니다.</p></div><a class="btn primary" href="<?= esc(site_url('admin/navigation/create')) ?>">+ 메뉴 추가</a></div>
<section class="card tbl-wrap">
<?php if (! $rows): ?><p class="muted">등록된 메뉴가 없습니다.</p><?php else: ?>
<table class="tbl"><thead><tr><th>순서</th><th>메뉴</th><th>키</th><th>링크</th><th>표시</th><th class="r">관리</th></tr></thead><tbody>
<?php foreach ($tops as $t): ?><?= $line($t, false) ?><?php foreach ($children[$t['id']] ?? [] as $c): ?><?= $line($c, true) ?><?php endforeach ?><?php endforeach ?>
<?php foreach ($orphans as $o): ?><?= $line($o, true) ?><?php endforeach ?>
</tbody></table>
<?php endif ?>
</section>
<?php $this->endSection() ?>
