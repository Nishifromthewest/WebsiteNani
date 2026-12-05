<?php
/**
 * isshin-menu.php — ISSHIN autumn menu, from the ISSHIN brandbook (prices current there).
 * Prices as on the ISSHIN menu cards (comma decimals, no € sign).
 */
return [
    ['kanji' => '塩パン', 'title' => 'Shio pan', 'lead' => ['en' => 'Our salt bread. Soft dough rolled around a baton of butter, baked until the base turns crisp and caramelised, finished with flaky sea salt. Best warm.', 'nl' => 'Ons zoutbrood. Zacht deeg rond een staafje boter, gebakken tot de onderkant krokant en gekaramelliseerd is, met vlokken zeezout. Het lekkerst nog warm.'],
     'hero' => true, 'note' => ['en' => 'Baked in small batches. When they’re gone, they’re gone.', 'nl' => 'In kleine porties gebakken. Op is op.'], 'items' => [
        ['Classic', 'Butter & flaky sea salt', '3,20'], ['Kabocha', 'Pumpkin-spice butter, toasted pepitas', '4,20'], ['Ube', 'Ube–coconut cream filling', '4,50'],
        ['Matcha', 'Matcha white-chocolate cream', '4,50'], ['Nori & sesame', 'Savoury: seaweed butter, black sesame', '3,90']]],
    ['kanji' => '珈琲', 'title' => 'Coffee', 'items' => [
        ['Isshin blend, nel drip', 'Flannel-filtered, dark and round', '5,00'], ['Single origin pour-over', 'Ask what’s on the grinder', '5,50'],
        ['Espresso', '', '2,90'], ['Americano', '', '3,50'], ['Cortado', '', '3,80'], ['Flat white', '', '4,50'], ['Cappuccino', '', '4,40'],
        ['Kuromitsu cold brew', 'Okinawan black sugar, milk, iced', '5,50']]],
    ['kanji' => '抹茶', 'title' => 'Matcha & tea', 'items' => [
        ['Matcha latte', 'Ceremonial grade, whisked to order', '5,40'], ['Usucha', 'Traditional whisked matcha, no milk', '5,00'],
        ['Hojicha latte', 'Roasted green tea, low caffeine', '5,00'], ['Yuzu green tea', 'Sencha with yuzu, bright and citrusy', '4,50'], ['Genmaicha', 'Green tea with toasted rice, pot', '4,20']]],
    ['kanji' => '秋限定', 'title' => 'Autumn specials', 'dark' => true, 'items' => [
        ['Kabocha spice latte', 'Roasted kabocha, cinnamon, ginger, clove, espresso', '5,90'], ['Kabocha spice hojicha', 'Roasted green tea, no coffee', '5,90'],
        ['Pumpkin cream cold brew', 'Cold brew under spiced pumpkin foam', '6,20'], ['Ube latte', 'Purple yam & coconut, gently sweet', '5,80'],
        ['Ube espresso', 'Iced ube milk, espresso poured over', '6,20'], ['Ube matcha', 'Iced, in three layers', '6,50']],
     'note' => ['en' => 'Oat or soy +0,50 · Extra shot +1,00 · Decaf on request', 'nl' => 'Haver- of sojamelk +0,50 · Extra shot +1,00 · Decaf op vraag']],
    ['kanji' => '朝', 'title' => 'Morning', 'sub' => ['en' => 'Until 11:00', 'nl' => 'Tot 11:00'], 'items' => [
        ['Morning set', 'Thick milk-bread toast, butter, soft-boiled egg, small salad and an Isshin nel drip', '11,50'],
        ['Ogura toast', 'Thick toast, salted butter, sweet red bean, the Nagoya kissaten classic', '7,50']]],
    ['kanji' => '食事', 'title' => 'All day', 'sub' => ['en' => 'From the NANI kitchen', 'nl' => 'Uit de keuken van NANI'], 'items' => [
        ['Tamago sando', 'Milk bread, soft egg salad, a little Japanese mayo', '9,50'], ['Katsu sando', 'Crisp pork cutlet, tonkatsu sauce, shredded cabbage', '12,50'],
        ['Napolitan', 'Kissaten spaghetti: ketchup-butter sauce, sausage, peppers, onion', '14,00'], ['Curry rice', 'Slow-cooked Japanese curry, rice, fukujinzuke pickles · with katsu +3,00', '14,50'],
        ['Onigiri set', 'Two rice balls (salmon, kombu), miso soup, pickles', '11,00'], ['Salmon rice bowl', 'NANI’s sushi salmon, sushi rice, avocado, cucumber, sesame, ponzu, miso soup', '16,50']]],
    ['kanji' => '焼き菓子', 'title' => 'Bakes & sweets', 'items' => [
        ['Kabocha basque cheesecake', 'Burnt top, spiced pumpkin middle', '6,50'], ['Castella', 'Honey sponge cake, by the slice', '4,50'],
        ['Ube butter mochi', 'Chewy centre, golden edges', '3,90'], ['Black sesame cookie', 'Brown butter, flaky salt', '3,50'],
        ['Coffee jelly', 'The kissaten classic, cream poured at the table', '5,50'], ['Purin', 'Custard pudding, burnt caramel', '5,50']]],
    ['kanji' => '組', 'title' => 'Sets', 'items' => [
        ['Side A set', 'Any shio pan + Isshin nel drip', '8,00'], ['Side B set', 'Any shio pan + an autumn special', '9,50'],
        ['Lunch set', 'Any dish + any drink: 2,00 off the drink', '']]],
];
