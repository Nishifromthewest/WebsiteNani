<?php
/**
 * home-content.php — homepage text & images, per language (en / nl / fr).
 * HARDCODED DATA — edit this file directly. There is no admin panel / database.
 *
 * Voice: NANI talks like the chef leaning over the counter (lively, warm, a bit cheeky).
 * The ISSHIN block talks like ISSHIN: calm, precise, quietly witty.
 * Prices: same as menu-data.php, written without the € sign (brandbook rule for menus).
 * Images and prices are shared by all languages and only set in 'en'; other languages fall back to them.
 */

// Which homepage sections are shown (applies to every language).
$HOME_SECTIONS = [
    'about'   => true,
    'howto'   => true,
    'dishes'  => true,
    'quote'   => true,
    'isshin'  => true,
    'gallery' => true,
    'cta'     => true,
];

$HOME = [
    'en' => [
        'hero' => [
            'eyebrow'  => 'Sushi & izakaya · Antwerpen Zuid',
            'title'    => 'Nani? Come in and find out.',
            'subtitle' => 'Small plates, sushi to share and sake under the lanterns on Gentplaats.',
            'image'    => 'assets/images/banner.webp',
        ],
        'about' => [
            'eyebrow' => 'なに · “what?”',
            'title'   => 'What’s good tonight?',
            'text'    => 'Nani (なに) means “what?”. It’s the first word you hear at the counter: what’s this, what’s next, what are we ordering? That’s how an izakaya works, the Japanese pub where the food matters as much as the drinks. A few plates, a round of sake, then another question for the chef.',
            'text2'   => 'NANI is the evening house on Gentplaats: black fascia, brass letters, paper lanterns over the terrace and a sushi counter inside. Halal and vegetarian options on the menu.',
            'image'   => 'assets/images/nani-52.webp',
            'image_alt' => 'Japanese beer, edamame and small plates on a dark wooden table',
            'btn_text' => 'Plan your visit',
            'btn_link' => '/contact',
        ],
        'howto' => [
            'eyebrow' => 'How to eat at NANI',
            'title'   => 'Order a little, then a little more.',
            'items' => [
                ['kanji' => 'おつまみ', 'reading' => 'otsumami · small plates', 'title' => 'Start small', 'text' => 'Two or three small plates for the table while you choose. Edamame, gyoza, karaage.'],
                ['kanji' => '寿司', 'reading' => 'sushi', 'title' => 'Share sushi', 'text' => 'About 12 pieces each as a main. Rolls, nigiri, or a boat in the middle of the table.'],
                ['kanji' => '焼き物', 'reading' => 'yakimono · from the grill', 'title' => 'Finish warm', 'text' => 'Something from the grill, with rice. Sake all the way through.'],
            ],
            'note' => 'Not sure? Ask us “nani?” and we’ll choose for the table.',
        ],
        'dishes' => [
            'eyebrow' => 'From the counter',
            'title'   => 'Start here.',
            'link'    => 'The full menu',
            'items' => [
                ['name' => 'Drunken shrimp', 'tag' => 'House', 'desc' => 'Our house special. Crisp marinated scampi, pomegranate and masago (fish roe) on a prawn cracker. Six pieces. Order two.', 'price' => '12.50', 'image' => 'assets/images/nani-59.webp'],
                ['name' => 'Green dragon', 'tag' => '', 'desc' => 'Spicy tuna roll under a blanket of avocado. Eight pieces.', 'price' => '13.00', 'image' => 'assets/images/nani-51.webp'],
                ['name' => 'Sake teriyaki', 'tag' => '', 'desc' => 'Grilled salmon (here sake means salmon), teriyaki sauce, vegetables and rice.', 'price' => '28.00', 'image' => 'assets/images/nani-82.webp'],
                ['name' => 'Maki boat', 'tag' => '', 'desc' => 'For the table: fried rolls, sashimi, nigiri, inside-out and futomaki. 24 pieces, or 48 for 70.00.', 'price' => '36.00', 'image' => 'assets/images/nani-93.webp'],
            ],
        ],
        'quote' => [
            'eyebrow' => 'Said at the table',
            'text'    => 'Absolutely delicious fresh sushi in a posh upscale atmosphere. The service was fantastic and very attentive.',
            'author'  => 'Matthew, on Google',
        ],
        'isshin' => [
            'eyebrow' => 'By day · ISSHIN at NANI',
            'title'   => 'One room, two tempos.',
            'text'    => 'Before the lanterns come on, the room belongs to ISSHIN (一心, “wholehearted”), our coffee kissaten. A kissaten is the Japanese listening café: coffee poured by hand, a record played start to finish, nobody in a hurry.',
            'items' => [
                'Pour-over and nel drip, coffee brewed through a flannel filter',
                'Hojicha, matcha and kuromitsu, a dark sugar syrup',
                'Shio pan, our salt bread, best warm',
                'Jazz on vinyl, and a record of the day',
            ],
            'whisper' => 'Kettle on, Side A.',
            'closing' => 'The record stops, the lanterns come on, the room is NANI’s.',
        ],
        'gallery' => [
            'eyebrow' => 'After dusk',
            'title'   => 'On the table.',
            'link'    => 'More photos',
            'images'  => ['assets/images/nani-50.webp', 'assets/images/nani-60.webp', 'assets/images/nani-57.webp', 'assets/images/nani-62.webp', 'assets/images/nani-88.webp', 'assets/images/nani-66.webp'],
        ],
        'cta' => [
            'title'   => 'Lanterns are on. The counter seats go first.',
            'text'    => 'Book a table in a minute, or walk in and take your chances at the counter.',
            'image'   => 'assets/images/nani-49.webp',
        ],
    ],

    'nl' => [
        'hero' => [
            'eyebrow'  => 'Sushi & izakaya · Antwerpen Zuid',
            'title'    => 'Nani? Kom binnen en ontdek het.',
            'subtitle' => 'Kleine gerechtjes, sushi om te delen en sake onder de lampionnen op de Gentplaats.',
        ],
        'about' => [
            'eyebrow' => 'なに · “wat?”',
            'title'   => 'Wat is er lekker vanavond?',
            'text'    => 'Nani (なに) betekent “wat?”. Het is het eerste woord dat je aan de toog hoort: wat is dit, wat komt er nu, wat bestellen we? Zo werkt een izakaya, het Japanse café waar het eten even belangrijk is als de drank. Een paar bordjes, een rondje sake en dan nog een vraag voor de chef.',
            'text2'   => 'NANI is het avondhuis op de Gentplaats: zwarte gevel, koperen letters, papieren lampionnen boven het terras en binnen een sushitoog. Met halal en vegetarische opties op de kaart.',
            'image_alt' => 'Japans bier, edamame en kleine gerechtjes op een donkere houten tafel',
            'btn_text' => 'Plan je bezoek',
        ],
        'howto' => [
            'eyebrow' => 'Zo eet je bij NANI',
            'title'   => 'Bestel een beetje, en dan nog een beetje.',
            'items' => [
                ['kanji' => 'おつまみ', 'reading' => 'otsumami · kleine gerechtjes', 'title' => 'Begin klein', 'text' => 'Twee of drie kleine gerechtjes voor de tafel terwijl je kiest. Edamame, gyoza, karaage.'],
                ['kanji' => '寿司', 'reading' => 'sushi', 'title' => 'Deel sushi', 'text' => 'Reken op een twaalftal stuks per persoon als hoofdgerecht. Rolls, nigiri of een boot midden op tafel.'],
                ['kanji' => '焼き物', 'reading' => 'yakimono · van de grill', 'title' => 'Eindig warm', 'text' => 'Iets van de grill, met rijst. Sake de hele avond door.'],
            ],
            'note' => 'Twijfel je? Vraag ons “nani?” en wij kiezen voor de tafel.',
        ],
        'dishes' => [
            'eyebrow' => 'Van de toog',
            'title'   => 'Begin hier.',
            'link'    => 'De volledige kaart',
            'items' => [
                ['name' => 'Drunken shrimp', 'tag' => 'Huis', 'desc' => 'Onze huisspecialiteit. Krokante gemarineerde scampi, granaatappel en masago (viskuit) op een kroepoek. Zes stuks. Bestel er twee.'],
                ['name' => 'Green dragon', 'tag' => '', 'desc' => 'Pikante tonijnrol onder een deken van avocado. Acht stuks.'],
                ['name' => 'Sake teriyaki', 'tag' => '', 'desc' => 'Gegrilde zalm (sake betekent hier zalm), teriyakisaus, groenten en rijst.'],
                ['name' => 'Maki boot', 'tag' => '', 'desc' => 'Voor de tafel: gefrituurde rolls, sashimi, nigiri, inside-out en futomaki. 24 stuks, of 48 voor 70.00.'],
            ],
        ],
        'quote' => [
            'eyebrow' => 'Gezegd aan tafel',
            'author'  => 'Matthew, op Google',
        ],
        'isshin' => [
            'eyebrow' => 'Overdag · ISSHIN bij NANI',
            'title'   => 'Eén ruimte, twee tempo’s.',
            'text'    => 'Voor de lampionnen aangaan, is de ruimte van ISSHIN (一心, “met heel je hart”), onze koffie-kissaten. Een kissaten is het Japanse luistercafé: koffie met de hand gezet, een plaat die van begin tot einde speelt, niemand die haast heeft.',
            'items' => [
                'Pour-over en nel drip, koffie gezet door een flanellen filter',
                'Hojicha, matcha en kuromitsu, een donkere suikersiroop',
                'Shio pan, ons zoutbrood, het lekkerst nog warm',
                'Jazz op vinyl, en elke dag een plaat van de dag',
            ],
            'whisper' => 'Waterkoker aan, kant A.',
            'closing' => 'De plaat stopt, de lampionnen gaan aan, de ruimte is van NANI.',
        ],
        'gallery' => [
            'eyebrow' => 'Na zonsondergang',
            'title'   => 'Op tafel.',
            'link'    => 'Meer foto’s',
        ],
        'cta' => [
            'title' => 'De lampionnen zijn aan. De plaatsen aan de toog gaan eerst.',
            'text'  => 'Reserveer in een minuutje, of loop binnen en waag je kans aan de toog.',
        ],
    ],

    'fr' => [
        'hero' => [
            'eyebrow'  => 'Sushi & izakaya · Antwerpen Zuid',
            'title'    => 'Nani ? Entrez et découvrez.',
            'subtitle' => 'Petites assiettes, sushis à partager et saké sous les lanternes de la Gentplaats.',
        ],
        'about' => [
            'eyebrow' => 'なに · « quoi ? »',
            'title'   => 'Qu’est-ce qui est bon ce soir ?',
            'text'    => 'Nani (なに) veut dire « quoi ? ». C’est le premier mot qu’on entend au comptoir : c’est quoi, ça ? et ensuite ? on commande quoi ? C’est ainsi que fonctionne un izakaya, le bistrot japonais où l’on mange autant qu’on trinque. Quelques assiettes, une tournée de saké, puis une nouvelle question pour le chef.',
            'text2'   => 'NANI, c’est la maison du soir sur la Gentplaats : façade noire, lettres en laiton, lanternes en papier au-dessus de la terrasse et un comptoir à sushis à l’intérieur. Options halal et végétariennes à la carte.',
            'image_alt' => 'Bière japonaise, edamame et petites assiettes sur une table en bois sombre',
            'btn_text' => 'Préparer votre visite',
        ],
        'howto' => [
            'eyebrow' => 'Comment manger chez NANI',
            'title'   => 'Commandez un peu, puis encore un peu.',
            'items' => [
                ['kanji' => 'おつまみ', 'reading' => 'otsumami · petites assiettes', 'title' => 'Commencez petit', 'text' => 'Deux ou trois petites assiettes pour la table pendant que vous choisissez. Edamame, gyoza, karaage.'],
                ['kanji' => '寿司', 'reading' => 'sushi', 'title' => 'Partagez les sushis', 'text' => 'Comptez une douzaine de pièces par personne en plat. Rolls, nigiri, ou un bateau au milieu de la table.'],
                ['kanji' => '焼き物', 'reading' => 'yakimono · du grill', 'title' => 'Finissez au chaud', 'text' => 'Un plat du grill, avec du riz. Du saké tout au long du repas.'],
            ],
            'note' => 'Vous hésitez ? Demandez-nous « nani ? » et nous choisissons pour la table.',
        ],
        'dishes' => [
            'eyebrow' => 'Du comptoir',
            'title'   => 'Commencez par ici.',
            'link'    => 'Toute la carte',
            'items' => [
                ['name' => 'Drunken shrimp', 'tag' => 'Maison', 'desc' => 'Notre spécialité maison. Scampis marinés croustillants, grenade et masago (œufs de poisson) sur un chip de crevette. Six pièces. Prenez-en deux.'],
                ['name' => 'Green dragon', 'tag' => '', 'desc' => 'Roll au thon épicé sous une couverture d’avocat. Huit pièces.'],
                ['name' => 'Sake teriyaki', 'tag' => '', 'desc' => 'Saumon grillé (ici, sake veut dire saumon), sauce teriyaki, légumes et riz.'],
                ['name' => 'Bateau maki', 'tag' => '', 'desc' => 'Pour la table : rolls frits, sashimi, nigiri, inside-out et futomaki. 24 pièces, ou 48 pour 70.00.'],
            ],
        ],
        'quote' => [
            'eyebrow' => 'Entendu à table',
            'author'  => 'Matthew, sur Google',
        ],
        'isshin' => [
            'eyebrow' => 'Le jour · ISSHIN chez NANI',
            'title'   => 'Une salle, deux tempos.',
            'text'    => 'Avant que les lanternes ne s’allument, la salle appartient à ISSHIN (一心, « de tout cœur »), notre kissaten. Le kissaten, c’est le café d’écoute japonais : un café versé à la main, un disque joué du début à la fin, personne de pressé.',
            'items' => [
                'Pour-over et nel drip, un café filtré à travers une flanelle',
                'Hojicha, matcha et kuromitsu, un sirop de sucre noir',
                'Shio pan, notre pain au sel, meilleur tiède',
                'Du jazz sur vinyle, et un disque du jour',
            ],
            'whisper' => 'Bouilloire allumée, face A.',
            'closing' => 'Le disque s’arrête, les lanternes s’allument, la salle est à NANI.',
        ],
        'gallery' => [
            'eyebrow' => 'Après le crépuscule',
            'title'   => 'Sur la table.',
            'link'    => 'Plus de photos',
        ],
        'cta' => [
            'title' => 'Les lanternes sont allumées. Les places au comptoir partent en premier.',
            'text'  => 'Réservez en une minute, ou passez tenter votre chance au comptoir.',
        ],
    ],
];

// Shared per-dish fields (price, image) come from the English list, so they only need to be edited once.
foreach (['nl', 'fr'] as $__l) {
    foreach ($HOME[$__l]['dishes']['items'] as $__i => $__d) {
        $HOME[$__l]['dishes']['items'][$__i] += $HOME['en']['dishes']['items'][$__i];
    }
}
