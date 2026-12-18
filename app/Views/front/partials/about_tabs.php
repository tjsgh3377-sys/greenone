<?php
/** 회사소개 하위 탭 @var \App\Libraries\Site $s @var string $current */
$items = [['overview', 'about'], ['greeting', 'greeting'], ['philosophy', 'philosophy'], ['certificates', 'certificates'], ['location', 'location']];
?>
<nav class="tabs" aria-label="<?= esc($s->t('nav.about')) ?>"><div class="wrap"><ul><?php foreach ($items as [$k, $h]): ?><li><a href="<?= esc($s->u($h)) ?>"<?= $k === $current ? ' aria-current="page"' : '' ?>><?= esc($s->t('nav.' . $k)) ?></a></li><?php endforeach ?></ul></div></nav>
