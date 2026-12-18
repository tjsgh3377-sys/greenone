<?php /** 하단 문의 띠 @var \App\Libraries\Site $s */ ?>
<section class="sec cta"><div class="wrap"><div class="cta-grid">
<div><p class="eyebrow"><?= esc($s->t('home.contact.eyebrow')) ?></p><h2><?= esc($s->t('home.contact.title')) ?></h2></div>
<div><div class="btn-row"><a class="btn btn-light btn-dl" href="<?= esc($s->a($s->catalog)) ?>" download><?= esc($s->t('home.contact.cta1')) ?></a><a class="btn btn-line-light" href="<?= esc($s->u('contact')) ?>"><?= esc($s->t('home.contact.cta2')) ?></a></div>
<dl class="cta-contact"><div><dt><?= esc($s->t('common.tel')) ?></dt><dd><a href="tel:<?= esc($s->telHref()) ?>"><?= esc($s->tel()) ?></a></dd></div><div><dt><?= esc($s->t('common.email')) ?></dt><dd><a href="mailto:<?= esc($s->co['email']) ?>"><?= esc($s->co['email']) ?></a></dd></div></dl></div>
</div></div></section>
