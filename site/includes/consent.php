<?php
/**
 * consent.php — cookie consent for the two optional third parties: Google Analytics and the Zenchef widget.
 *
 * Nothing optional loads before the visitor says yes. Refusing is one click, as easy as accepting
 * (Belgian DPA guidance). The choice is kept in the visitor's browser (localStorage "nani_consent",
 * 6 months) and can be changed via "Cookie settings" in the footer.
 *
 * Switch things on in site.php:  SEO['ga_id'] = 'G-XXXX'  and/or  ZENCHEF_WIDGET_ON = true.
 * The banner only appears when at least one of them is on. Update privacy.php (cookies section) first.
 */
function consent_services()
{
    $s = [];
    if (SEO['ga_id'] !== '') $s[] = 'analytics';
    if (defined('ZENCHEF_WIDGET_ON') && ZENCHEF_WIDGET_ON) $s[] = 'reservations';
    return $s;
}

function ct($k)
{
    static $T = [
        'en' => ['title' => 'Cookies', 'body' => 'This site only uses what it needs to work. With your permission we also load: {list}. You can change this at any time.',
                 'yes' => 'Accept', 'no' => 'Only necessary', 'choose' => 'Choose', 'save' => 'Save choice', 'analytics' => 'Visit statistics (Google Analytics)', 'reservations' => 'Booking window (Zenchef)', 'settings' => 'Cookie settings', 'more' => 'Privacy notice'],
        'nl' => ['title' => 'Cookies', 'body' => 'Deze site gebruikt alleen wat nodig is om te werken. Met je toestemming laden we ook: {list}. Je kan dit altijd wijzigen.',
                 'yes' => 'Akkoord', 'no' => 'Alleen noodzakelijke', 'choose' => 'Zelf kiezen', 'save' => 'Keuze bewaren', 'analytics' => 'Bezoekstatistieken (Google Analytics)', 'reservations' => 'Reservatievenster (Zenchef)', 'settings' => 'Cookie-instellingen', 'more' => 'Privacyverklaring'],
        'fr' => ['title' => 'Cookies', 'body' => 'Ce site n’utilise que le nécessaire pour fonctionner. Avec votre accord, nous chargeons aussi : {list}. Vous pouvez modifier ce choix à tout moment.',
                 'yes' => 'Accepter', 'no' => 'Uniquement le nécessaire', 'choose' => 'Choisir', 'save' => 'Enregistrer', 'analytics' => 'Statistiques de visite (Google Analytics)', 'reservations' => 'Fenêtre de réservation (Zenchef)', 'settings' => 'Paramètres cookies', 'more' => 'Confidentialité'],
    ];
    return $T[LANG][$k] ?? $T['en'][$k];
}

/** <template>s that only become real scripts after consent. Call in the footer. */
function consent_payloads($pageKey)
{
    $out = '';
    if (SEO['ga_id'] !== '') {
        $id = e(SEO['ga_id']);
        $out .= '<template data-consent="analytics"><script async src="https://www.googletagmanager.com/gtag/js?id=' . $id . '"></script>'
              . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . $id . '",{anonymize_ip:true});</script></template>';
    }
    if (in_array('reservations', consent_services(), true) && $pageKey === 'home')
        $out .= '<template data-consent="reservations">' . RESERVATION_WIDGET_CODE . '</template>';
    return $out;
}

function consent_banner()
{
    $svc = consent_services();
    if (!$svc) return '';
    $h = '<div class="consent" id="consent" role="dialog" aria-modal="false" aria-labelledby="consent-t" hidden>'
       . '<p class="consent-t" id="consent-t">' . e(ct('title')) . '</p><p class="consent-b">' . e(str_replace('{list}', implode(', ', array_map('ct', $svc)), ct('body'))) . ' <a href="' . e(url('privacy')) . '">' . e(ct('more')) . '</a></p>'
       . '<div class="consent-opts" id="consent-opts" hidden>';
    foreach ($svc as $s) $h .= '<label><input type="checkbox" value="' . $s . '"> ' . e(ct($s)) . '</label>';
    $h .= '</div><div class="consent-btns">'
       . '<button type="button" class="btn btn-line" data-c="no">' . e(ct('no')) . '</button>'
       . '<button type="button" class="btn btn-line" data-c="choose">' . e(ct('choose')) . '</button>'
       . '<button type="button" class="btn btn-line" data-c="save" hidden>' . e(ct('save')) . '</button>'
       . '<button type="button" class="btn btn-brass" data-c="yes">' . e(ct('yes')) . '</button>'
       . '</div></div>';
    $h .= '<script>(function(){var K="nani_consent",SV=' . json_encode($svc) . ',box=document.getElementById("consent"),opts=document.getElementById("consent-opts");'
       . 'function get(){try{var c=JSON.parse(localStorage.getItem(K)||"null");if(c&&c.v===1&&Date.now()-c.at<15552e6)return c;}catch(e){}return null;}'
       . 'function run(c){document.querySelectorAll("template[data-consent]").forEach(function(t){if(!c[t.dataset.consent]||t.dataset.done)return;t.dataset.done=1;'
       . 'Array.prototype.forEach.call(t.content.childNodes,function(n){if(n.tagName==="SCRIPT"){var s=document.createElement("script");for(var i=0;i<n.attributes.length;i++)s.setAttribute(n.attributes[i].name,n.attributes[i].value);s.text=n.textContent;document.body.appendChild(s);}else document.body.appendChild(n.cloneNode(true));});});}'
       . 'function save(c){var o=get()||{},off=SV.some(function(s){return o[s]&&!c[s]});c.v=1;c.at=Date.now();try{localStorage.setItem(K,JSON.stringify(c))}catch(e){}box.hidden=true;if(off){location.reload();return;}run(c);}'
       . 'function all(v){var c={};SV.forEach(function(s){c[s]=v});return c;}'
       . 'function open(){var c=get()||{};opts.querySelectorAll("input").forEach(function(i){i.checked=!!c[i.value]});box.hidden=false;var b=box.querySelector("button");if(b)b.focus();}'
       . 'box.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;var a=b.dataset.c;'
       . 'if(a==="yes")save(all(true));else if(a==="no")save(all(false));'
       . 'else if(a==="choose"){opts.hidden=false;b.hidden=true;box.querySelector("[data-c=save]").hidden=false;opts.querySelector("input").focus();}'
       . 'else if(a==="save"){var c=all(false);opts.querySelectorAll("input").forEach(function(i){c[i.value]=i.checked});save(c);}});'
       . 'document.addEventListener("click",function(e){if(e.target.closest("[data-consent-open]")){e.preventDefault();open();}});'
       . 'var c=get();if(c)run(c);else box.hidden=false;})();</script>';
    return $h;
}
