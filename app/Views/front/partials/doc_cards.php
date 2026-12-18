<?php
/**
 * 인증서 / 지식재산권 카드 — 입력된 부가 정보만 표시
 * @var \App\Libraries\Site $s @var array $items @var string $lb @var array $metaKeys [[필드, 라벨키], …] @var array|null $typeNames
 */
$C = $s->tx('certificates');
foreach ($items as $c):
    $name = ($c['name' . $s->sfx()] ?? '') ?: ($c['nameKo'] ?? '');
    $meta = [];
    if (! empty($typeNames) && isset($typeNames[$c['type'] ?? ''])) {
        $meta[] = $typeNames[$c['type']];
    }
    foreach ($metaKeys as [$k, $lab]) {
        if (! empty($c[$k])) {
            $meta[] = ($C[$lab] ?? '') . ' ' . $c[$k];
        }
    }
    $desc = $c['desc' . $s->sfx()] ?? '';
    $src  = $s->a($c['image']) . (! empty($c['imageVersion']) ? '?v=' . $c['imageVersion'] : '');
?><a class="cert" href="<?= esc($src) ?>" data-lb="<?= esc($lb) ?>" data-cap="<?= esc($name) ?>" data-alt="<?= esc($name) ?>"><span class="cert-img"><?= $s->img($src, $name, $c['w'] ?? null, $c['h'] ?? null) ?></span><span class="cert-name"><?= esc($name) ?></span><?php if ($s->L === 'ko' && ! empty($c['nameEn'])): ?><span class="cert-en" lang="en"><?= esc($c['nameEn']) ?></span><?php endif ?><?php if ($meta): ?><span class="cert-meta"><?= esc(implode(' · ', $meta)) ?></span><?php endif ?><?php if ($desc !== ''): ?><span class="cert-desc"><?= esc($desc) ?></span><?php endif ?></a><?php endforeach;
