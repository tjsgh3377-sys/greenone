<?php
/**
 * 문의하기 — 양식은 /api/contact 로 전송(public/js/site.js), 실패 시 이메일 안내
 * @var \App\Libraries\Site $s @var array $T @var array $trail
 */
$this->extend('front/layout');
$this->section('content');
$mail = $s->co['email'];
?>
<?= view('front/partials/page_hero', ['s' => $s, 'eyebrow' => $T['eyebrow'] ?? '', 'h1' => $T['h1'] ?? '', 'lead' => $T['lead'] ?? '', 'trail' => $trail]) ?>
<section class="sec sec-tight"><div class="wrap"><div class="ct-grid">
<div>
<div class="ct-block"><h2 class="block-title"><?= esc($T['domesticTitle'] ?? '') ?></h2><a class="ct-big" href="tel:<?= esc($s->telHref()) ?>"><?= esc($s->tel()) ?></a><p><?= esc($T['domesticDesc'] ?? '') ?></p></div>
<div class="ct-block"><h2 class="block-title"><?= esc($T['exportTitle'] ?? '') ?></h2><a class="ct-mail" href="mailto:<?= esc($mail) ?>"><?= esc($mail) ?></a><p><?= esc($T['exportDesc'] ?? '') ?></p></div>
<div class="ct-block"><h2 class="block-title"><?= esc($T['infoTitle'] ?? '') ?></h2><dl class="facts"><div><dt><?= esc($s->t('common.fax')) ?></dt><dd><?= esc($s->fax()) ?></dd></div><div><dt><?= esc($s->t('common.address')) ?></dt><dd><?= esc($s->address()) ?></dd></div></dl>
<p class="u-mt-22"><a class="arrow-link" href="<?= esc($s->u('location')) ?>"><?= esc($T['locationCta'] ?? '') ?></a></p></div>
</div>
<form class="form" data-contact-form action="<?= esc(site_url('api/contact')) ?>" method="post" data-lang="<?= esc($s->L) ?>" data-sending="<?= esc($T['sending'] ?? '') ?>" data-sent="<?= esc($T['sent'] ?? '') ?>" data-failed="<?= esc(str_replace('{email}', $mail, $T['failed'] ?? '')) ?>" novalidate>
<h2><?= esc($T['formTitle'] ?? '') ?></h2><p class="fine"><?= esc($T['formNote'] ?? '') ?></p>
<div class="form-grid">
<div class="field full"><label for="f-type2"><?= esc($T['fType'] ?? '') ?></label><select id="f-type2" name="inquiry_type"><option><?= esc($T['fTypeQuote'] ?? '') ?></option><option><?= esc($T['fTypeExport'] ?? '') ?></option><option><?= esc($T['fTypeEtc'] ?? '') ?></option></select></div>
<div class="field"><label for="f-name"><?= esc($T['fName'] ?? '') ?></label><input id="f-name" name="name" maxlength="50" autocomplete="name" required></div>
<div class="field"><label for="f-company"><?= esc($T['fCompany'] ?? '') ?></label><input id="f-company" name="company" maxlength="100" autocomplete="organization"></div>
<div class="field"><label for="f-phone"><?= esc($T['fPhone'] ?? '') ?></label><input id="f-phone" name="phone" type="tel" maxlength="50" autocomplete="tel"></div>
<div class="field"><label for="f-email"><?= esc($T['fEmail'] ?? '') ?></label><input id="f-email" name="email" type="email" maxlength="100" autocomplete="email"></div>
<div class="field full"><label for="f-product"><?= esc($T['fProduct'] ?? '') ?></label><input id="f-product" name="product" maxlength="200"></div>
<div class="field full"><label for="f-message"><?= esc($T['fMessage'] ?? '') ?></label><textarea id="f-message" name="message" maxlength="5000" required></textarea></div>
<div class="field full field-check"><label><input type="checkbox" name="agree" value="1" required> <span><?= esc($T['fAgree'] ?? '') ?></span></label></div>
<div class="vh" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" tabindex="-1" autocomplete="off"></div>
</div>
<button type="submit" class="btn btn-solid"><?= esc($T['fSubmit'] ?? '') ?></button>
<p class="form-status" data-form-status role="status" aria-live="polite" hidden></p>
<p class="fine form-fallback"><?= esc(str_replace('{email}', $mail, $T['fFallback'] ?? '')) ?></p>
</form>
</div></div></section>
<?php $this->endSection() ?>
