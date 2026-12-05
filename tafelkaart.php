<?php
/**
 * tafelkaart.php — printable table cards (A4 with four A6 cards): Google review QR and menu QR, NL + EN.
 * Open /tafelkaart, print on thick paper (A4, no margins / "actual size"), cut in four.
 * The QR codes are fixed images (assets/qr/) pointing at naniantwerp.be/review and /menu.
 */
require __DIR__ . '/includes/site.php';
header('X-Robots-Tag: noindex, nofollow');
$qr = fn($n) => file_get_contents(__DIR__ . '/assets/qr/' . $n . '.svg');
$review = '<div class="card"><p class="k">NANI · なに</p><h2>Hoe was je avond?</h2><p class="en">How was your evening?</p>'
        . '<div class="qr">' . $qr('review') . '</div>'
        . '<p class="b">Een paar woorden op Google helpen ons meer dan je denkt.</p><p class="b en">A few words on Google help us more than you think.</p><p class="u">naniantwerp.be/review</p></div>';
$menu = '<div class="card"><p class="k">NANI · なに</p><h2>De kaart</h2><p class="en">The menu</p>'
      . '<div class="qr">' . $qr('menu') . '</div>'
      . '<p class="b">Allergieën of vragen? Zeg het ons gerust.</p><p class="b en">Allergies or questions? Just ask us.</p><p class="u">naniantwerp.be/menu</p></div>';
?><!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Tafelkaartjes · NANI</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/fonts/fonts.css">
<style>
@page{size:A4;margin:0}
*{box-sizing:border-box}body{margin:0;background:#6b6258;font-family:Jost,sans-serif;color:#141210}
.note{max-width:210mm;margin:16px auto;color:#EDE4D3;font-size:14px;font-weight:400}
.sheet{width:210mm;height:297mm;margin:0 auto 24px;display:grid;grid-template:1fr 1fr/1fr 1fr;background:#EDE4D3}
.card{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:12mm 10mm;border:.2mm dashed #B8A68C}
.k{font-size:9pt;letter-spacing:.28em;color:#5E3520;margin:0 0 5mm}
h2{font-family:'Shippori Mincho B1',serif;font-weight:500;font-size:22pt;margin:0;line-height:1.15}
.en{color:#5E3520;margin:1mm 0 0;font-size:11pt}
.qr{width:46mm;height:46mm;margin:7mm 0 6mm;padding:2mm;background:#EDE4D3}.qr svg{width:100%;height:100%;display:block}
.b{font-size:10pt;line-height:1.45;margin:0;max-width:70mm}.b.en{font-size:9.5pt;margin-top:1mm}
.u{font-size:8.5pt;letter-spacing:.12em;color:#5E3520;margin:5mm 0 0}
@media print{body{background:none}.note{display:none}.sheet{margin:0}}
</style></head><body>
<main><h1 class="note">Tafelkaartjes</h1><p class="note">Afdrukken op A4, werkelijke grootte, zonder marges. Dik papier, in vier knippen. De QR-codes werken pas als de site online staat.</p>
<div class="sheet"><?= $review, $review, $menu, $menu ?></div></main>
</body></html>
