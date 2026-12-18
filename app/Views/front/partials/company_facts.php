<?php
/** 회사 기본 정보 표 @var \App\Libraries\Site $s */
$co = $s->co;
?>
<dl class="facts">
<div><dt><?= esc($s->t('common.company')) ?></dt><dd><?= esc($co['nameKo'] . ' / ' . $co['nameEn']) ?></dd></div>
<div><dt><?= esc($s->t('common.ceo')) ?></dt><dd><?= esc($s->ln($co, 'ceo')) ?></dd></div>
<div><dt><?= esc($s->t('common.business')) ?></dt><dd><?= esc($s->ln($co, 'business')) ?></dd></div>
<div><dt><?= esc($s->t('common.registration')) ?></dt><dd><?= esc($s->ln($co, 'registration')) ?></dd></div>
<div><dt><?= esc($s->t('common.address')) ?></dt><dd><?= esc($s->address()) ?></dd></div>
<div><dt><?= esc($s->t('common.tel')) ?></dt><dd><a href="tel:<?= esc($s->telHref()) ?>"><?= esc($s->tel()) ?></a></dd></div>
<div><dt><?= esc($s->t('common.fax')) ?></dt><dd><?= esc($s->fax()) ?></dd></div>
<div><dt><?= esc($s->t('common.email')) ?></dt><dd><a href="mailto:<?= esc($co['email']) ?>"><?= esc($co['email']) ?></a></dd></div>
</dl>
