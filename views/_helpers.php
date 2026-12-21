<?php
function product_card(array $p, string $brand = '', array $f = [], bool $hidden = false): string
{
    $href = url('produkt/' . $p['slug']);
    $m = param_map($p['params'] ?? '');
    $data = '';
    foreach ($f as $k => $v) {
        $data .= ' data-' . $k . '="' . e($v) . '"';
    }
    if ($f) {
        $data .= ' data-search="' . e($p['name'] . ' ' . $p['code'] . ' ' . $brand . ' ' . ($p['cat_name'] ?? '')) . '"';
    }
    $h = '<article class="pcard"' . $data . ($hidden ? ' hidden' : '') . '>';
    $h .= '<a class="pc-img" href="' . e($href) . '"><img src="' . e(img_url($p['image'] ?? null)) . '" alt="' . e($p['name']) . '" loading="lazy" width="900" height="900"></a>';
    $h .= '<div class="pc-body"><div class="pc-meta"><b>' . e($brand) . '</b><span>' . (!empty($p['code']) ? 'kód ' . e($p['code']) : '') . '</span></div>';
    $h .= '<h3><a href="' . e($href) . '">' . e($p['name']) . '</a></h3>';
    $size = $m['Návin'] ?? $m['Rozměr'] ?? '';
    $specs = [
        'Vrstvy' => $m['Počet vrstev'] ?? '',
        (isset($m['Návin']) || !isset($m['Rozměr']) ? 'Návin' : 'Rozměr') => str_replace('x', '×', $size),
        (isset($m['Kusů v balení']) || !isset($m['Rolí v balení']) ? 'V balení' : 'Rolí v bal.') => $m['Kusů v balení'] ?? $m['Rolí v balení'] ?? '',
    ];
    $h .= '<dl class="pc-specs">';
    foreach ($specs as $label => $value) {
        $h .= '<div><dt>' . e($label) . '</dt><dd>' . e($value !== '' ? $value : '–') . '</dd></div>';
    }
    $h .= '</dl><form method="post" action="' . e(url('kosik/pridat')) . '" class="add-form">' . csrf_field();
    $h .= '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI'] ?? '/') . '">';
    $h .= '<label class="qty"><span class="sr">Počet balení</span><input type="number" name="qty" value="1" min="1" max="99999" inputmode="numeric"><span class="unit">bal.</span></label>';
    $h .= '<button class="btn btn-sm" type="submit">Poptat</button></form></div></article>';
    return $h;
}

function breadcrumbs(array $items): string
{
    $h = '<nav class="crumbs" aria-label="Drobečková navigace"><a href="' . e(url('/')) . '">Úvod</a>';
    foreach ($items as $label => $href) {
        $h .= ' <span>/</span> ' . ($href ? '<a href="' . e($href) . '">' . e($label) . '</a>' : '<span>' . e($label) . '</span>');
    }
    return $h . '</nav>';
}

function brand_logo(array $s): string
{
    $f = 'img/brand/' . $s['slug'] . '.png';
    return is_file(ROOT . '/assets/' . $f)
        ? '<img class="brand-logo" src="' . e(asset($f)) . '" alt="' . e($s['name']) . '" loading="lazy">'
        : '<span class="series-name">' . e($s['name']) . '</span>';
}

function catalog_sidebar(array $tree, string $activeSeries = '', string $activeCat = ''): string
{
    $h = '<aside class="sidebar"><div class="side-title">Značky</div><ul class="side-tree">';
    foreach ($tree as $s) {
        $open = $s['slug'] === $activeSeries;
        $h .= '<li class="' . ($open ? 'open' : '') . '"><a class="s" href="' . e(url('katalog/' . $s['slug'])) . '">' . e($s['name']) . '</a>';
        if ($open) {
            $h .= '<ul>';
            foreach ($s['cats'] as $c) {
                $h .= '<li><a class="' . ($c['slug'] === $activeCat ? 'act' : '') . '" href="' . e(url('katalog/' . $s['slug'] . '/' . $c['slug'])) . '">' . e($c['name']) . '</a></li>';
            }
            $h .= '</ul>';
        }
        $h .= '</li>';
    }
    return $h . '</ul></aside>';
}

function download_cards(array $downloads): string
{
    $h = '<div class="downloads-grid">';
    foreach ($downloads as $d) {
        $thumb = 'img/brand/kat-' . preg_replace('~^[a-f0-9]{16}-|\.pdf$~', '', $d['file']) . '.jpg';
        $file = ROOT . '/uploads/' . $d['file'];
        $h .= '<a class="card download" href="' . e(url('uploads/' . rawurlencode($d['file']))) . '" target="_blank" rel="noopener">';
        if (is_file(ROOT . '/assets/' . $thumb)) {
            $h .= '<img src="' . e(asset($thumb)) . '" alt="" loading="lazy" width="331" height="468">';
        }
        $size = is_file($file) ? ' · ' . number_format(filesize($file) / 1048576, 1, ',', ' ') . ' MB' : '';
        $h .= '<span><strong>' . e($d['title']) . '</strong><small class="muted">PDF' . e($size) . '</small><span class="btn btn-sm">⬇ Stáhnout</span></span></a>';
    }
    return $h . '</div>';
}
