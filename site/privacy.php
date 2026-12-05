<?php
/**
 * privacy.php — privacy notice (EN / NL / FR).
 * v2, 5 Dec 2026: legal bases, retention periods (enforced by includes/retention.php), cookies, processors.
 * DRAFT, not legal advice: have it checked by a lawyer or the accountant before relying on it.
 * Update the processor list if the mail provider or host changes.
 */
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'privacy';
$PAGE_TITLE = null; // set below from the language block
$PAGE_DESC  = '';
$mail = SITE['email'];
$P = [
  'en' => ['Privacy', 'How we handle your details.', [
    ['Who we are', 'NANI Sushi & Izakaya is run by NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Questions about your data: ' . $mail . '.'],
    ['What we collect', 'When you order online: your name, phone number, e-mail address, your order and any note you add. When you send a group or event request: your name, contact details and the details of your request. Bookings go through Zenchef, which has its own privacy notice.'],
    ['Why, and on what legal basis', 'To prepare your order and contact you about it (to perform our contract with you, GDPR art. 6.1.b). To answer a group or event request (steps you asked for before a contract, art. 6.1.b). To keep our accounts as Belgian law requires (legal obligation, art. 6.1.c). After a takeaway order, the confirmation e-mail asks how it was (our legitimate interest in getting better, art. 6.1.f); you can object at any time. We never send newsletters without asking first.'],
    ['How long we keep it', 'Your name, phone number, e-mail address and note on a takeaway order are deleted after 6 months. The order itself (number, date, dishes, amount) stays in our accounts for as long as Belgian accounting law requires. Group and event requests that do not lead to a booking are deleted after 12 months.'],
    ['Who else sees it', 'Only the companies that run the site for us: our web host (Hostinger) and our e-mail provider (Brevo, EU), which sends the order e-mails. They work on our instructions under a data processing agreement. We do not sell your details or share them for advertising.'],
    ['Cookies and storage', 'The site uses no analytics or advertising cookies. While you order, your basket is kept in your own browser (local storage) and a session cookie keeps your checkout secure; both are needed for ordering and expire on their own. Fonts are served from our own server. The Book a table button takes you to Zenchef’s booking page, which has its own cookie policy.'],
    ['Your rights', 'You can ask to see, correct or delete your details, object to how we use them, or ask for a copy, by e-mailing ' . $mail . '. We answer within one month. If you are not satisfied with our answer, you can contact the Belgian Data Protection Authority (dataprotectionauthority.be).'],
  ]],
  'nl' => ['Privacy', 'Hoe we met je gegevens omgaan.', [
    ['Wie we zijn', 'NANI Sushi & Izakaya wordt uitgebaat door NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Vragen over je gegevens: ' . $mail . '.'],
    ['Wat we bewaren', 'Bij een online bestelling: je naam, telefoonnummer, e-mailadres, je bestelling en je opmerking. Bij een aanvraag voor een groep of event: je naam, contactgegevens en de details van je aanvraag. Reservaties lopen via Zenchef, dat een eigen privacyverklaring heeft.'],
    ['Waarom, en op welke grond', 'Om je bestelling klaar te maken en je erover te contacteren (uitvoering van onze overeenkomst, AVG art. 6.1.b). Om je aanvraag voor een groep of event te beantwoorden (stappen die je zelf vroeg vóór een overeenkomst, art. 6.1.b). Om onze boekhouding bij te houden zoals de Belgische wet vraagt (wettelijke plicht, art. 6.1.c). Na een afhaalbestelling vraagt de bevestigingsmail hoe het was (ons gerechtvaardigd belang om beter te worden, art. 6.1.f); je kan daar altijd bezwaar tegen maken. We sturen nooit nieuwsbrieven zonder het eerst te vragen.'],
    ['Hoe lang we het bewaren', 'Je naam, telefoonnummer, e-mailadres en opmerking bij een afhaalbestelling wissen we na 6 maanden. De bestelling zelf (nummer, datum, gerechten, bedrag) blijft in onze boekhouding zolang de Belgische boekhoudwet dat vraagt. Aanvragen voor groepen en events die geen reservatie worden, wissen we na 12 maanden.'],
    ['Wie het nog ziet', 'Alleen de bedrijven die de site voor ons draaien: onze webhost (Hostinger) en onze e-mailprovider (Brevo, EU), die de bestelmails verstuurt. Ze werken in onze opdracht, met een verwerkersovereenkomst. We verkopen je gegevens niet en delen ze niet voor reclame.'],
    ['Cookies en opslag', 'De site gebruikt geen analyse- of reclamecookies. Terwijl je bestelt, bewaart je eigen browser je mandje (lokale opslag) en houdt een sessiecookie het afrekenen veilig; beide zijn nodig om te bestellen en vervallen vanzelf. De lettertypes komen van onze eigen server. De knop Reserveer een tafel brengt je naar de reservatiepagina van Zenchef, met een eigen cookiebeleid.'],
    ['Je rechten', 'Je kan je gegevens inkijken, laten verbeteren of wissen, bezwaar maken tegen hoe we ze gebruiken, of een kopie vragen, via ' . $mail . '. We antwoorden binnen een maand. Ben je niet tevreden met ons antwoord, dan kan je terecht bij de Gegevensbeschermingsautoriteit (gegevensbeschermingsautoriteit.be).'],
  ]],
  'fr' => ['Confidentialité', 'Comment nous traitons vos données.', [
    ['Qui nous sommes', 'NANI Sushi & Izakaya est exploité par NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Questions sur vos données : ' . $mail . '.'],
    ['Ce que nous collectons', 'Pour une commande en ligne : votre nom, numéro de téléphone, adresse e-mail, votre commande et votre remarque. Pour une demande de groupe ou d’événement : votre nom, vos coordonnées et les détails de votre demande. Les réservations passent par Zenchef, qui a sa propre déclaration de confidentialité.'],
    ['Pourquoi, et sur quelle base', 'Pour préparer votre commande et vous contacter à ce sujet (exécution de notre contrat, RGPD art. 6.1.b). Pour répondre à votre demande de groupe ou d’événement (mesures demandées avant un contrat, art. 6.1.b). Pour tenir notre comptabilité comme la loi belge l’exige (obligation légale, art. 6.1.c). Après une commande à emporter, l’e-mail de confirmation vous demande si tout était bon (notre intérêt légitime à nous améliorer, art. 6.1.f) ; vous pouvez vous y opposer à tout moment. Nous n’envoyons jamais de newsletter sans vous le demander.'],
    ['Combien de temps', 'Votre nom, numéro de téléphone, adresse e-mail et remarque liés à une commande à emporter sont supprimés après 6 mois. La commande elle-même (numéro, date, plats, montant) reste dans notre comptabilité aussi longtemps que la loi comptable belge l’exige. Les demandes de groupe ou d’événement qui n’aboutissent pas à une réservation sont supprimées après 12 mois.'],
    ['Qui d’autre y a accès', 'Uniquement les entreprises qui font tourner le site pour nous : notre hébergeur (Hostinger) et notre service d’e-mail (Brevo, UE), qui envoie les e-mails de commande. Ils agissent sur nos instructions, avec un contrat de sous-traitance. Nous ne vendons pas vos données et ne les partageons pas pour de la publicité.'],
    ['Cookies et stockage', 'Le site n’utilise aucun cookie d’analyse ou de publicité. Pendant votre commande, votre panier est gardé dans votre propre navigateur (stockage local) et un cookie de session sécurise le paiement ; les deux sont nécessaires pour commander et expirent d’eux-mêmes. Les polices viennent de notre propre serveur. Le bouton Réserver une table vous mène à la page de réservation de Zenchef, qui a sa propre politique de cookies.'],
    ['Vos droits', 'Vous pouvez consulter, corriger ou supprimer vos données, vous opposer à leur utilisation ou en demander une copie, en écrivant à ' . $mail . '. Nous répondons dans un délai d’un mois. Si notre réponse ne vous satisfait pas, vous pouvez contacter l’Autorité de protection des données (autoriteprotectiondonnees.be).'],
  ]],
];
[$pTitle, $sub, $blocks] = $P[LANG] ?? $P['en'];
$PAGE_TITLE = $pTitle . ' | ' . SITE['full_name'];
// When Google Analytics or the Zenchef widget is switched on (consent.php), say so, and that it needs consent.
require_once __DIR__ . '/includes/consent.php';
if (consent_services()) $blocks[] = [
    ['en' => 'Optional services', 'nl' => 'Optionele diensten', 'fr' => 'Services optionnels'][LANG] ?? 'Optional services',
    str_replace('{list}', implode(', ', array_map('ct', consent_services())), [
        'en' => 'Only if you agree in the cookie banner, we also load: {list}. These services may set their own cookies and receive your IP address. You can withdraw your consent at any time via Cookie settings at the bottom of every page.',
        'nl' => 'Alleen als je akkoord gaat in de cookiemelding, laden we ook: {list}. Deze diensten kunnen eigen cookies plaatsen en ontvangen je IP-adres. Je kan je toestemming altijd intrekken via Cookie-instellingen onderaan elke pagina.',
        'fr' => 'Uniquement si vous l’acceptez dans le bandeau cookies, nous chargeons aussi : {list}. Ces services peuvent placer leurs propres cookies et reçoivent votre adresse IP. Vous pouvez retirer votre accord à tout moment via Paramètres cookies en bas de chaque page.',
    ][LANG] ?? ''),
];
$PAGE_DESC = $sub . ' NIS BV, ' . SITE['address'] . '.';
require __DIR__ . '/includes/header.php';
echo page_head('NANI', $pTitle, $sub);
?>
<section class="section"><div class="container" style="max-width:760px">
<?php foreach ($blocks as [$h, $txt]): ?>
  <h2 class="h3"><?= e($h) ?></h2>
  <p><?= e($txt) ?></p>
<?php endforeach; ?>
  <p class="small quiet"><?= e(['en' => 'Last changed', 'nl' => 'Laatst gewijzigd', 'fr' => 'Dernière modification'][LANG] ?? 'Last changed') ?>: 5 · 12 · 2026 · v2</p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
