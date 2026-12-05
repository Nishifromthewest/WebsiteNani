<?php
/**
 * privacy.php — privacy notice (EN / NL / FR).
 * DRAFT written 5 Dec 2026, not legal advice: have it checked by a lawyer or the accountant before relying on it.
 * Update the processor list if the mail provider or host changes.
 */
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'privacy';
$PAGE_TITLE = t('privacy_link', 'Privacy') . ' | ' . SITE['full_name'];
$PAGE_DESC  = '';
$mail = SITE['email'];
$P = [
  'en' => ['Privacy', 'How we handle your details.', [
    ['Who we are', 'NANI Sushi & Izakaya is run by NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Questions about your data: ' . $mail . '.'],
    ['What we collect', 'When you order online: your name, phone number, e-mail address, your order and any note you add. When you send a group or event request: your name, contact details and the details of your request. Bookings go through Zenchef, which has its own privacy notice.'],
    ['Why', 'To prepare your order and contact you about it, to answer your request, and to keep our bookkeeping as the law requires. After a takeaway order we send you one e-mail asking how it was; you can ignore it, and we never send newsletters without asking first.'],
    ['Who else sees it', 'Only the companies that help us run the site: our web host and our e-mail provider, which send the order e-mails for us. We do not sell or share your details for advertising. The site loads its fonts from Google Fonts, which sees your IP address.'],
    ['How long', 'Order details are kept as long as our bookkeeping obligations require. Event requests are deleted once they are no longer needed.'],
    ['Your rights', 'You can ask to see, correct or delete your details, or object to how we use them, by e-mailing ' . $mail . '. If you are not satisfied with our answer, you can contact the Belgian Data Protection Authority (gegevensbeschermingsautoriteit.be).'],
  ]],
  'nl' => ['Privacy', 'Hoe we met je gegevens omgaan.', [
    ['Wie we zijn', 'NANI Sushi & Izakaya wordt uitgebaat door NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Vragen over je gegevens: ' . $mail . '.'],
    ['Wat we bewaren', 'Bij een online bestelling: je naam, telefoonnummer, e-mailadres, je bestelling en je opmerking. Bij een aanvraag voor een groep of event: je naam, contactgegevens en de details van je aanvraag. Reservaties lopen via Zenchef, dat een eigen privacyverklaring heeft.'],
    ['Waarom', 'Om je bestelling klaar te maken en je erover te contacteren, om je aanvraag te beantwoorden, en om onze boekhouding bij te houden zoals de wet vraagt. Na een afhaalbestelling sturen we één e-mail met de vraag hoe het was; je mag die negeren, en we sturen nooit nieuwsbrieven zonder het eerst te vragen.'],
    ['Wie het nog ziet', 'Alleen de bedrijven die ons helpen de site te laten draaien: onze webhost en onze e-mailprovider, die de bestelmails voor ons verstuurt. We verkopen je gegevens niet en delen ze niet voor reclame. De site laadt lettertypes van Google Fonts, dat je IP-adres ziet.'],
    ['Hoe lang', 'Bestelgegevens bewaren we zo lang als onze boekhoudplicht vraagt. Aanvragen voor events wissen we zodra we ze niet meer nodig hebben.'],
    ['Je rechten', 'Je kan je gegevens inkijken, laten verbeteren of wissen, of bezwaar maken tegen hoe we ze gebruiken, via ' . $mail . '. Ben je niet tevreden met ons antwoord, dan kan je terecht bij de Gegevensbeschermingsautoriteit (gegevensbeschermingsautoriteit.be).'],
  ]],
  'fr' => ['Confidentialité', 'Comment nous traitons vos données.', [
    ['Qui nous sommes', 'NANI Sushi & Izakaya est exploité par NIS BV (' . SITE['company_no'] . '), ' . SITE['address'] . '. Questions sur vos données : ' . $mail . '.'],
    ['Ce que nous collectons', 'Pour une commande en ligne : votre nom, numéro de téléphone, adresse e-mail, votre commande et votre remarque. Pour une demande de groupe ou d’événement : votre nom, vos coordonnées et les détails de votre demande. Les réservations passent par Zenchef, qui a sa propre déclaration de confidentialité.'],
    ['Pourquoi', 'Pour préparer votre commande et vous contacter à ce sujet, répondre à votre demande et tenir notre comptabilité comme la loi l’exige. Après une commande à emporter, nous envoyons un seul e-mail pour savoir si tout était bon ; vous pouvez l’ignorer, et nous n’envoyons jamais de newsletter sans vous le demander.'],
    ['Qui d’autre y a accès', 'Uniquement les entreprises qui font tourner le site : notre hébergeur et notre service d’e-mail, qui envoie les e-mails de commande pour nous. Nous ne vendons pas vos données et ne les partageons pas pour de la publicité. Le site charge ses polices depuis Google Fonts, qui voit votre adresse IP.'],
    ['Combien de temps', 'Les données de commande sont conservées aussi longtemps que nos obligations comptables l’exigent. Les demandes d’événement sont supprimées dès qu’elles ne sont plus nécessaires.'],
    ['Vos droits', 'Vous pouvez consulter, corriger ou supprimer vos données, ou vous opposer à leur utilisation, en écrivant à ' . $mail . '. Si notre réponse ne vous satisfait pas, vous pouvez contacter l’Autorité de protection des données (autoriteprotectiondonnees.be).'],
  ]],
];
[$title, $sub, $blocks] = $P[LANG] ?? $P['en'];
$PAGE_DESC = $sub . ' NIS BV, ' . SITE['address'] . '.';
require __DIR__ . '/includes/header.php';
echo page_head('NANI', $title, $sub);
?>
<section class="section"><div class="container" style="max-width:760px">
<?php foreach ($blocks as [$h, $txt]): ?>
  <h2 class="h3"><?= e($h) ?></h2>
  <p><?= e($txt) ?></p>
<?php endforeach; ?>
  <p class="small quiet">5 · 12 · 2026</p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
