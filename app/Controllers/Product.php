<?php

namespace App\Controllers;

/**
 * 제품 — 카테고리 목록(/ko/road-stud) · 제품 상세(/ko/products/lt-accent)
 */
class Product extends FrontController
{
    public function category(string $lang, string $slug)
    {
        $s = $this->site($lang, $slug);
        $C = $s->cat[$slug] ?? null;
        if (! $C) {
            $this->notFound();
        }
        $sfx   = $s->sfx();
        $name  = $s->ln($C, 'name');
        $gs    = $s->groupsOf($slug);
        $trail = [[$s->t('common.home'), ''], [$s->t('nav.products'), $s->productsHref], [$name, $slug]];
        $ld    = $s->crumbLd($trail) . $s->jsonld([
            '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name,
            'itemListElement' => array_map(fn ($i, $g) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s->ln($g, 'name'), 'url' => $s->u('products/' . $g['id'])], array_keys($gs), $gs),
        ]);

        return $this->render('product/list', $s, [
            'C' => $C, 'gs' => $gs, 'trail' => $trail, 'name' => $name,
            'eyebrow' => ($C['eyebrow'] ?? '') ?: strtoupper($C['nameEn'] ?? ''), 'lead' => $C['lead' . $sfx] ?? '',
            'title' => ($C['seoTitle' . $sfx] ?? '') ?: $name . ' | ' . $s->t('detail.titleSuffix'),
            'desc' => ($C['seoDesc' . $sfx] ?? '') ?: (($C['lead' . $sfx] ?? '') ?: $name),
            'group' => 'products', 'current' => $s->navKeyForCategory($slug), 'ld' => $ld,
        ]);
    }

    public function detail(string $lang, string $slug)
    {
        $s = $this->site($lang, 'products/' . $slug);
        $g = $s->gmap[$slug] ?? null;
        if (! $g) {
            $this->notFound();
        }
        $cat  = $s->cat[$g['category']];
        $name = $s->ln($g, 'name');
        $gs   = $s->groupsOf($g['category']);
        $idx  = array_search($slug, array_column($gs, 'id'), true);
        $prev = $idx > 0 ? $gs[$idx - 1] : null;
        $next = $gs[$idx + 1] ?? null;
        $models = $g['models'];
        $trail  = [[$s->t('common.home'), ''], [$s->t('nav.products'), $s->productsHref], [$s->ln($cat, 'name'), $cat['page']], [$name, 'products/' . $slug]];

        // 구조화 데이터 (가격·리뷰·재고 없음)
        $variants = array_map(fn ($m) => [
            '@type' => 'Product', 'name' => $s->ln($m, 'name') . ' ' . $m['model'], 'model' => $m['model'], 'sku' => $m['model'], 'image' => $s->a($m['images'][0]['src']),
            'identifier' => ['@type' => 'PropertyValue', 'propertyID' => 'KONEPS', 'name' => $s->t('common.procurementId'), 'value' => $m['procurementId']],
            'additionalProperty' => array_map(fn ($sp) => ['@type' => 'PropertyValue', 'name' => $s->specLabel($sp), 'value' => $sp[$lang]], $m['specifications']),
        ], $models);
        $pld = ['@context' => 'https://schema.org', '@type' => 'ProductGroup', 'name' => $name, 'productGroupID' => $g['id'], 'category' => $s->ln($cat, 'name'),
            'brand' => ['@type' => 'Brand', 'name' => 'GreenOne'], 'manufacturer' => ['@type' => 'Organization', 'name' => $s->ln($s->co, 'name')],
            'image' => $s->a($s::groupImage($g)['src']), 'hasVariant' => $variants];
        $desc = $g['description' . $s->sfx()];
        if ($desc) {
            $pld['description'] = implode(' ', array_map(fn ($x) => rtrim($x, '.') . '.', $desc));
        }
        $modelNames = array_column($models, 'model');
        $title = $name . ' | ' . implode(' · ', array_slice($modelNames, 0, 3)) . ' | ' . $s->t('detail.titleSuffix');
        $mdesc = mb_substr($name . ' — ' . implode(', ', $modelNames) . '. ' . $s->t('common.procurementId') . ' ' . implode(', ', array_column($models, 'procurementId')) . '.', 0, 300);

        return $this->render('product/detail', $s, [
            'g' => $g, 'cat' => $cat, 'name' => $name, 'prev' => $prev, 'next' => $next, 'trail' => $trail, 'desc_list' => $desc,
            'title' => $title, 'desc' => $mdesc, 'group' => 'products', 'current' => $s->navKeyForCategory($g['category']),
            'ld' => $s->jsonld($pld) . $s->crumbLd($trail),
        ]);
    }
}
