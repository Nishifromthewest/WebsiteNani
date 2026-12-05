<?php
/** mod-events.php — Admin → Events: group & event requests from the website. */
require_once dirname(__DIR__, 2) . '/includes/events-store.php';

function events_handle($act)
{
    if ($act !== 'event_upd') return false;
    $id = (string)($_POST['ev'] ?? ''); $st = (string)($_POST['status'] ?? ''); $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 1000);
    if (!isset(EVENT_STATUS[$st])) return false;
    events_update(function ($d) use ($id, $st, $note) {
        foreach ($d as &$e) if ($e['id'] === $id) { if ($e['status'] !== $st) $e['log'][] = ['at' => date('c'), 'status' => $st]; $e['status'] = $st; $e['note'] = $note; }
        unset($e); return $d;
    });
    flash('Aanvraag bijgewerkt.'); return true;
}

function events_page()
{
    $all = events_all(); $f = (string)($_GET['st'] ?? 'open');
    $list = array_filter($all, fn($e) => $f === 'all' || ($f === 'open' ? in_array($e['status'], ['new', 'talk'], true) : $e['status'] === $f));
    $cnt = fn($s) => count(array_filter($all, fn($e) => $e['status'] === $s));
    echo '<h1 class="h">Groepen &amp; events</h1><p class="quiet">Aanvragen via de pagina Groepen &amp; events op de website. Antwoord per mail of telefoon en houd hier de status bij.</p>';
    echo '<div class="stats"><div><span class="lbl">Nieuw</span><strong>' . $cnt('new') . '</strong></div><div><span class="lbl">In gesprek</span><strong>' . $cnt('talk') . '</strong></div><div><span class="lbl">Bevestigd</span><strong>' . $cnt('ok') . '</strong></div></div>';
    echo '<div class="chips filters">'; foreach (['open' => 'Open', 'new' => 'Nieuw', 'talk' => 'In gesprek', 'ok' => 'Bevestigd', 'no' => 'Afgezegd', 'all' => 'Alles'] as $k => $n) echo '<a class="btn btn-sm ' . ($f === $k ? 'btn-brass' : 'btn-line') . '" href="' . e(self_url('admin.php', 'events', ['st' => $k])) . '">' . e($n) . '</a>'; echo '</div>';
    if (!$list) echo '<section class="card"><p class="quiet">Geen aanvragen in deze lijst.</p></section>';
    foreach ($list as $e) {
        $lang = $e['lang'] ?? 'nl'; $greet = ['nl' => 'Hallo', 'fr' => 'Bonjour', 'en' => 'Hi'][$lang] ?? 'Hallo';
        $subject = ['nl' => 'Je aanvraag bij NANI', 'fr' => 'Votre demande chez NANI', 'en' => 'Your request at NANI'][$lang] ?? 'Je aanvraag bij NANI';
        $mail = 'mailto:' . rawurlencode($e['email']) . '?subject=' . rawurlencode($subject . ' · ' . $e['date']) . '&body=' . rawurlencode($greet . ' ' . explode(' ', $e['name'])[0] . ",\n\n\n\nNANI · Gentplaats 3, Antwerpen · " . SITE['phone1']);
        echo '<section class="card req"><div class="req-head"><div><strong>' . e(EVENT_TYPES[$e['type']]['nl'] ?? $e['type']) . ' · ' . (int)$e['guests'] . ' personen</strong><p>' . e(nl_date($e['date'])) . ($e['time'] ? ' · ' . e($e['time']) : '') . '</p></div><span class="status st-' . ($e['status'] === 'ok' ? 'ok' : ($e['status'] === 'no' ? 'nee' : 'open')) . '">' . e(EVENT_STATUS[$e['status']]) . '</span></div>'
           . '<p><strong>' . e($e['name']) . '</strong> · <a href="tel:' . e(preg_replace('/\s/', '', $e['phone'])) . '">' . e($e['phone']) . '</a> · <a href="' . e($mail) . '">' . e($e['email']) . '</a> <span class="small quiet">(' . e(strtoupper($lang)) . ')</span></p>'
           . ($e['budget'] ? '<p class="small">Budget: ' . e($e['budget']) . '</p>' : '') . ($e['diet'] ? '<p class="small">Dieet / allergieën: ' . e($e['diet']) . '</p>' : '') . ($e['message'] ? '<p>' . nl2br(e($e['message'])) . '</p>' : '')
           . '<p class="small quiet">Ontvangen ' . e(nl_short($e['created']) . ' ' . hhmm($e['created'])) . ' · ' . e($e['id']) . '</p>'
           . '<form method="post" class="form inline" action="' . e(self_url('admin.php', 'events', ['st' => $f])) . '">' . csrf_field() . '<input type="hidden" name="act" value="event_upd"><input type="hidden" name="ev" value="' . e($e['id']) . '">'
           . '<label class="lbl" for="evn_' . e($e['id']) . '">Interne notitie</label><textarea class="in" id="evn_' . e($e['id']) . '" name="note" rows="2" maxlength="1000">' . e($e['note'] ?? '') . '</textarea><div class="row-actions">';
        foreach (EVENT_STATUS as $k => $n) echo '<button class="btn btn-sm ' . ($e['status'] === $k ? 'btn-brass' : 'btn-line') . '" name="status" value="' . $k . '">' . e($n) . '</button>';
        echo '<a class="btn btn-sm btn-line" href="' . e($mail) . '">Antwoord per mail</a></div></form></section>';
    }
}
