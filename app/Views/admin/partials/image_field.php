<?php
/**
 * 이미지 업로드 칸 (현재 이미지 미리보기 + 파일 선택)
 * @var string $name 파일 입력 이름 @var string|null $src 현재 이미지 경로(public/ 기준) @var string $label @var string|null $hint
 */
?><div class="f img-field">
<span class="f-l"><?= esc($label) ?></span>
<div class="img-row"><div class="img-prev"><?php if (! empty($src)): ?><img src="<?= esc(base_url($src)) ?>" alt=""><?php else: ?><span class="muted">이미지 없음</span><?php endif ?></div>
<div><input type="file" name="<?= esc($name) ?>" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview><small class="hint"><?= esc($hint ?? 'JPG·PNG, 최대 ' . config('Upload')->maxImageMB . 'MB. 저장하면 웹용(WebP)으로 자동 변환됩니다.') ?></small></div></div>
</div>
