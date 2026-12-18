<?php
/**
 * 서브페이지 상단 (빵부스러기 · 제목 · 리드)
 * @var \App\Libraries\Site $s @var string $eyebrow @var string $h1 @var string $lead @var array $trail [[이름, 페이지], …]
 */
$last = count($trail) - 1;
?>
<section class="ph"><div class="ph-in"><div class="ph-text"><nav aria-label="breadcrumb"><ol class="crumb"><?php foreach ($trail as $i => [$n, $h]): ?><li><?php if ($h !== null && $i < $last): ?><a href="<?= esc($s->u($h)) ?>"><?= esc($n) ?></a><?php else: ?><span aria-current="page"><?= esc($n) ?></span><?php endif ?></li><?php endforeach ?></ol></nav>
<p class="eyebrow"><?= esc($eyebrow) ?></p><h1><?= esc($h1) ?></h1><?php if (($lead ?? '') !== ''): ?><p class="lead"><?= esc($lead) ?></p><?php endif ?></div></div></section>
