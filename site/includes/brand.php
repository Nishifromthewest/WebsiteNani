<?php
/**
 * brand.php — NANI / ISSHIN marks and the small line icons used on the site.
 * Drawn from the NANI and ISSHIN brandbooks. Inline SVG, so they stay sharp at any size.
 *
 *   mon(48)                       NANI lantern mon, brass on black (5, 3 or 2 ribs chosen by size)
 *   mon(48, '#141210', '#EDE4D3') black on canvas
 *   isshin_mark(40)               ISSHIN record mark (min. 32 px)
 *   icon('phone')                 line icon, takes the text colour
 *
 * Rules from the brandbook: never fill the ring, never add a centre dot, the tassel is always Shu red,
 * never put the mon in a box or badge. The record and the lantern never appear inside each other.
 */

const BRAND = [
    'black'   => '#141210',
    'brass'   => '#D9A55B',
    'teak'    => '#5E3520',
    'plaster' => '#B8A68C',
    'canvas'  => '#EDE4D3',
    'moss'    => '#2E3A2B',
    'shu'     => '#B0352B',
];

/**
 * NANI mon. $body = lantern + ring colour, $ground = the colour behind it (used for the ribs).
 * 36 px and up: 5 ribs. 16–35 px: 3 ribs. Under 16 px: 2 ribs.
 */
function mon($size = 48, $body = BRAND['brass'], $ground = BRAND['black'], $label = 'NANI')
{
    $s = (int)$size; $shu = BRAND['shu'];
    $a = $label === '' ? 'aria-hidden="true"' : 'role="img" aria-label="' . e($label) . '"';
    $open = '<svg class="mon" viewBox="0 0 200 200" width="' . $s . '" height="' . $s . '" ' . $a . '>';
    if ($s >= 36) {
        return $open
            . '<circle cx="100" cy="100" r="93" fill="none" stroke="' . $body . '" stroke-width="4"/>'
            . '<circle cx="100" cy="100" r="86" fill="none" stroke="' . $body . '" stroke-width="1"/>'
            . '<path d="M100 30 V42" stroke="' . $body . '" stroke-width="2.4"/>'
            . '<rect x="80" y="42" width="40" height="11" rx="2" fill="' . $body . '"/>'
            . '<path d="M80 55 C44 66 44 136 80 147 L120 147 C156 136 156 66 120 55 Z" fill="' . $body . '"/>'
            . '<g fill="none" stroke="' . $ground . '" stroke-width="2.4" stroke-linecap="round">'
            . '<path d="M61 71 Q100 76 139 71"/><path d="M55 86 Q100 91 145 86"/><path d="M53 101 Q100 106 147 101"/>'
            . '<path d="M55 116 Q100 121 145 116"/><path d="M61 131 Q100 136 139 131"/></g>'
            . '<rect x="80" y="147" width="40" height="11" rx="2" fill="' . $body . '"/>'
            . '<path d="M100 158 V164" stroke="' . $body . '" stroke-width="2"/>'
            . '<path d="M95 164 H105 L103.5 180 H96.5 Z" fill="' . $shu . '"/></svg>';
    }
    if ($s >= 16) {
        return $open
            . '<circle cx="100" cy="100" r="92" fill="none" stroke="' . $body . '" stroke-width="7"/>'
            . '<rect x="78" y="40" width="44" height="13" rx="2" fill="' . $body . '"/>'
            . '<path d="M80 55 C44 66 44 136 80 147 L120 147 C156 136 156 66 120 55 Z" fill="' . $body . '"/>'
            . '<g fill="none" stroke="' . $ground . '" stroke-width="5"><path d="M56 82 Q100 88 144 82"/>'
            . '<path d="M54 104 Q100 110 146 104"/><path d="M58 126 Q100 131 142 126"/></g>'
            . '<rect x="78" y="147" width="44" height="13" rx="2" fill="' . $body . '"/>'
            . '<path d="M94 162 H106 L104 182 H96 Z" fill="' . $shu . '"/></svg>';
    }
    return $open
        . '<circle cx="100" cy="100" r="90" fill="none" stroke="' . $body . '" stroke-width="12"/>'
        . '<path d="M78 48 C40 62 40 138 78 152 L122 152 C160 138 160 62 122 48 Z" fill="' . $body . '"/>'
        . '<path d="M50 84 H150 M50 116 H150" stroke="' . $ground . '" stroke-width="9"/>'
        . '<path d="M92 158 H108 L105 180 H95 Z" fill="' . $shu . '"/></svg>';
}

/** NANI wordmark lockup: mon + NANI + SUSHI & IZAKAYA + なに. */
function nani_lockup($monSize = 40, $sub = true)
{
    return '<span class="lockup">' . mon($monSize, BRAND['brass'], BRAND['black'], '')
        . '<span class="lockup-text"><span class="wordmark">NANI</span>'
        . ($sub ? '<span class="lockup-sub"><span>SUSHI &amp; IZAKAYA</span><span class="kana">なに</span></span>' : '')
        . '</span></span>';
}

/** ISSHIN record mark. $onLight = black record for Canvas backgrounds. */
function isshin_mark($size = 40, $onLight = false)
{
    $s = max(32, (int)$size);
    $disc = $onLight ? BRAND['black'] : '#0B0908';
    $rim = $onLight ? BRAND['black'] : BRAND['brass'];
    $groove = $onLight ? '#5A5047' : BRAND['brass'];
    $gop = $onLight ? '1' : '0.35';
    $shine = $onLight ? '#9A8C7C' : BRAND['brass'];
    $hole = $onLight ? BRAND['canvas'] : BRAND['black'];
    $g = '';
    foreach ([40, 35, 30, 25] as $r) $g .= '<circle cx="50" cy="50" r="' . $r . '" fill="none" stroke="' . $groove . '" stroke-width="0.8" opacity="' . $gop . '"/>';
    return '<svg class="record" viewBox="0 0 100 100" width="' . $s . '" height="' . $s . '" role="img" aria-label="ISSHIN">'
        . '<circle cx="50" cy="50" r="46" fill="' . $disc . '" stroke="' . $rim . '" stroke-width="2.5"/>' . $g
        . '<path d="M17.09 31 A38 38 0 0 1 37 14.29" fill="none" stroke="' . $shine . '" stroke-width="2" stroke-linecap="round" opacity="0.85"/>'
        . '<path d="M82.91 69 A38 38 0 0 1 63 85.71" fill="none" stroke="' . $shine . '" stroke-width="2" stroke-linecap="round" opacity="0.85"/>'
        . '<circle cx="50" cy="50" r="17" fill="' . BRAND['shu'] . '"/>'
        . '<line x1="43" y1="42" x2="57" y2="42" stroke="' . BRAND['canvas'] . '" stroke-width="2.4" stroke-linecap="round"/>'
        . '<circle cx="50" cy="50" r="2.4" fill="' . $hole . '"/></svg>';
}

/** Thin line icons (24 px grid, 1.5 stroke). They take the current text colour. */
function icon($name, $size = 18)
{
    static $P = [
        'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'pin'     => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'mail'    => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
        'bag'     => '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'minus'   => '<path d="M5 12h14"/>',
        'check'   => '<path d="m5 12 5 5 9-10"/>',
        'arrow-r' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-l' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'chev-l'  => '<path d="m15 5-7 7 7 7"/>',
        'chev-r'  => '<path d="m9 5 7 7-7 7"/>',
        'zoom-in' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4M11 8v6M8 11h6"/>',
        'zoom-out'=> '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4M8 11h6"/>',
        'rotate'  => '<path d="M20 12a8 8 0 1 1-2.3-5.7"/><path d="M20 4v5h-5"/>',
        'expand'  => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'list'    => '<path d="M9 7h11M9 12h11M9 17h11M4 7h.01M4 12h.01M4 17h.01"/>',
        'trash'   => '<path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13"/>',
        'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.01"/>',
        'chat'    => '<path d="M4 19.5 5.3 16A8 8 0 1 1 8 18.7z"/>',
    ];
    if (!isset($P[$name])) return '';
    return '<svg class="ic" viewBox="0 0 24 24" width="' . (int)$size . '" height="' . (int)$size . '" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $P[$name] . '</svg>';
}

/** Compact page header used on inner pages. */
function page_head($eyebrow, $title, $sub = '', $extra = '')
{
    return '<section class="page-head"><div class="container">'
        . '<div class="page-head-text">'
        . '<p class="label brass">' . e($eyebrow) . '</p>'
        . '<h1 class="h1">' . e($title) . '</h1>'
        . ($sub !== '' ? '<p class="lead">' . e($sub) . '</p>' : '')
        . $extra
        . '</div>' . mon(120, BRAND['brass'], BRAND['black'], '')
        . '</div></section>';
}
