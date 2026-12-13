<?php
/**
 * mod-course.php — Cursus: short lessons for the team, each with an optional quiz.
 * Lessons live in staff/data/course.json (first filled from course-seed.json) and are edited in Admin → Cursus.
 * Each lesson is for 'foh', 'boh' or 'all'. Progress per person in staff/data/course-progress.json.
 */

const COURSE_SEED = __DIR__ . '/course-seed.json';

function course_lessons()
{
    $d = sd_read('course.json', []);
    if (!$d) {
        $seed = is_file(COURSE_SEED) ? json_decode((string)file_get_contents(COURSE_SEED), true) : null;
        $d = ['lessons' => $seed['lessons'] ?? []];
        sd_update('course.json', fn($x) => $x ?: $d);
    }
    return array_values($d['lessons'] ?? []);
}
function course_lesson($id) { foreach (course_lessons() as $l) if ($l['id'] === $id) return $l; return null; }
function course_progress() { return sd_read('course-progress.json', []); }
function course_done($p) { return !empty($p['passed']) || (!empty($p['read_at']) && empty($p['total'])); }

/** Tiny, safe text format: "## kop", "- punt", "**vet**", blank line = new paragraph. Everything is escaped first. */
function course_md($text)
{
    $out = ''; $inList = false; $para = [];
    $flush = function () use (&$para, &$out) { if ($para) { $out .= '<p>' . implode('<br>', $para) . '</p>'; $para = []; } };
    foreach (preg_split('/\R/', (string)$text) as $line) {
        $t = trim($line);
        $h = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($t));
        if (str_starts_with($t, '- ')) { $flush(); if (!$inList) { $out .= '<ul class="course-list">'; $inList = true; } $out .= '<li>' . substr($h, 2) . '</li>'; continue; }
        if ($inList) { $out .= '</ul>'; $inList = false; }
        if ($t === '') { $flush(); continue; }
        if (str_starts_with($t, '## ')) { $flush(); $out .= '<h3 class="h3">' . substr($h, 3) . '</h3>'; continue; }
        $para[] = $h;
    }
    if ($inList) $out .= '</ul>';
    $flush();
    return $out;
}

/** Quiz <-> text for the admin editor. Blocks separated by a blank line: question, then "* right" and "- wrong" lines. */
function course_quiz_to_text(array $quiz)
{
    return implode("\n\n", array_map(function ($q) {
        $lines = [$q['q']]; foreach ($q['options'] as $i => $o) $lines[] = ($i === $q['answer'] ? '* ' : '- ') . $o; return implode("\n", $lines);
    }, $quiz));
}
function course_quiz_from_text($text)
{
    $quiz = [];
    foreach (preg_split('/\R\s*\R/', trim((string)$text)) as $block) {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block)))); if (count($lines) < 3) continue;
        $q = ['q' => mb_substr(array_shift($lines), 0, 300), 'options' => [], 'answer' => -1];
        foreach ($lines as $l) { if (!preg_match('/^([*-])\s*(.+)$/u', $l, $m)) continue; if ($m[1] === '*' && $q['answer'] < 0) $q['answer'] = count($q['options']); $q['options'][] = mb_substr($m[2], 0, 200); }
        if (count($q['options']) >= 2 && $q['answer'] >= 0) $quiz[] = $q;
    }
    return array_slice($quiz, 0, 15);
}

function course_handle($act, $isAdmin)
{
    $uid = current_user()['id'] ?? '';
    if ($act === 'course_read' || $act === 'course_quiz') {
        $l = course_lesson((string)($_POST['lesson'] ?? ''));
        if (!$l || !team_sees($l['team'] ?? 'all')) { flash('Die les bestaat niet (meer).', 'err'); return true; }
        $rec = ['read_at' => date('c')];
        if ($act === 'course_quiz' && !empty($l['quiz'])) {
            $ans = (array)($_POST['a'] ?? []); $ok = 0; $wrong = [];
            foreach ($l['quiz'] as $i => $q) { if (isset($ans[$i]) && (int)$ans[$i] === (int)$q['answer']) $ok++; else $wrong[] = $i + 1; }
            $rec += ['score' => $ok, 'total' => count($l['quiz']), 'passed' => $ok === count($l['quiz'])];
            flash($rec['passed'] ? 'Alles juist. Les afgerond.' : "$ok van " . count($l['quiz']) . ' juist. Lees de les nog eens en probeer opnieuw (fout: vraag ' . implode(', ', $wrong) . ').', $rec['passed'] ? 'ok' : 'warn');
        } else flash('Les gelezen.');
        sd_update('course-progress.json', function ($p) use ($uid, $l, $rec) {
            $old = $p[$uid][$l['id']] ?? [];
            $rec['tries'] = ($old['tries'] ?? 0) + (isset($rec['total']) ? 1 : 0);
            if (!empty($old['passed']) && empty($rec['passed'])) $rec = array_merge($rec, ['passed' => true, 'score' => $old['score'], 'total' => $old['total']]);  // a pass stays a pass
            $p[$uid][$l['id']] = $rec; return $p;
        });
        $_GET['l'] = $l['id'];
        return true;
    }
    if (!$isAdmin) return false;
    if ($act === 'course_save') {
        $id = (string)($_POST['id'] ?? ''); $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 120);
        $team = (string)($_POST['team'] ?? 'all'); if (!in_array($team, ['foh', 'boh', 'all'], true)) $team = 'all';
        $body = mb_substr(str_replace("\r", '', (string)($_POST['body'] ?? '')), 0, 20000);
        $quiz = course_quiz_from_text((string)($_POST['quiz'] ?? ''));
        if ($title === '') { flash('Geef de les een titel.', 'err'); return true; }
        if ($id === '') $id = substr(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: 'les')), 0, 40) . '-' . substr(sd_id(''), -4);
        course_lessons();
        sd_update('course.json', function ($d) use ($id, $title, $team, $body, $quiz) {
            $row = ['id' => $id, 'title' => $title, 'team' => $team, 'body' => $body, 'quiz' => $quiz, 'updated' => date('c')];
            foreach ($d['lessons'] as &$l) if ($l['id'] === $id) { $l = $row; return $d; }
            unset($l); $d['lessons'][] = $row; return $d;
        });
        flash('Les “' . $title . '” bewaard' . ($quiz ? ' met ' . count($quiz) . (count($quiz) === 1 ? ' quizvraag.' : ' quizvragen.') : ' (zonder quiz).')); return true;
    }
    if ($act === 'course_del') {
        $id = (string)($_POST['id'] ?? '');
        sd_update('course.json', function ($d) use ($id) { $d['lessons'] = array_values(array_filter($d['lessons'], fn($l) => $l['id'] !== $id)); return $d; });
        flash('Les verwijderd.'); return true;
    }
    if ($act === 'course_move') {
        $id = (string)($_POST['id'] ?? ''); $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        sd_update('course.json', function ($d) use ($id, $dir) {
            foreach ($d['lessons'] as $i => $l) if ($l['id'] === $id) { $j = $i + $dir; if (isset($d['lessons'][$j])) [$d['lessons'][$i], $d['lessons'][$j]] = [$d['lessons'][$j], $d['lessons'][$i]]; break; }
            return $d;
        });
        return true;
    }
    return false;
}

function course_staff_page()
{
    $uid = current_user()['id']; $mine = course_progress()[$uid] ?? [];
    $lessons = array_values(array_filter(course_lessons(), fn($l) => team_sees($l['team'] ?? 'all')));
    $url = self_url('index.php', 'cursus');
    $id = (string)($_GET['l'] ?? '');
    if ($id !== '' && ($l = course_lesson($id)) && team_sees($l['team'] ?? 'all')) {
        $p = $mine[$l['id']] ?? [];
        echo '<p><a class="btn-text" href="' . e($url) . '">← Alle lessen</a></p><h1 class="h">' . e($l['title']) . '</h1>';
        echo '<section class="card course-body">' . course_md($l['body']) . '</section>';
        if (!empty($l['quiz'])) {
            echo '<section class="card"><h2 class="h2">Quiz</h2>' . (!empty($p['passed']) ? '<p class="flash flash-ok">Afgerond op ' . e(nl_short($p['read_at'])) . '.</p>' : (isset($p['score']) ? '<p class="flash flash-warn">Vorige poging: ' . (int)$p['score'] . ' van ' . (int)$p['total'] . ' juist.</p>' : ''))
               . '<form method="post" class="form" action="' . e(self_url('index.php', 'cursus', ['l' => $l['id']])) . '">' . csrf_field() . '<input type="hidden" name="act" value="course_quiz"><input type="hidden" name="lesson" value="' . e($l['id']) . '">';
            foreach ($l['quiz'] as $i => $q) {
                // options are shown in a fixed shuffled order per lesson+question, so the right answer is not always first
                $order = array_keys($q['options']); mt_srand(crc32($l['id'] . $i)); shuffle($order); mt_srand();
                echo '<fieldset class="quiz-q"><legend class="lbl">' . ($i + 1) . '. ' . e($q['q']) . '</legend><div class="checks">';
                foreach ($order as $k) echo '<label class="check"><input type="radio" name="a[' . $i . ']" value="' . $k . '" required><span>' . e($q['options'][$k]) . '</span></label>';
                echo '</div></fieldset>';
            }
            echo '<button class="btn btn-brass">Controleer</button></form></section>';
        } elseif (empty($p['read_at'])) {
            echo '<form method="post" action="' . e(self_url('index.php', 'cursus', ['l' => $l['id']])) . '">' . csrf_field() . '<input type="hidden" name="act" value="course_read"><input type="hidden" name="lesson" value="' . e($l['id']) . '"><button class="btn btn-brass">Ik heb dit gelezen</button></form>';
        } else echo '<p class="flash flash-ok">Gelezen op ' . e(nl_short($p['read_at'])) . '.</p>';
        return;
    }
    $done = count(array_filter($lessons, fn($l) => course_done($mine[$l['id']] ?? [])));
    echo '<h1 class="h">Cursus</h1><p class="quiet">Korte lessen over hoe we werken bij NANI. Lees ze in je eerste week en maak de quiz. ' . $done . ' van ' . count($lessons) . ' afgerond.</p>';
    if (!$lessons) { echo '<section class="card"><p class="quiet">Nog geen lessen voor jouw team.</p></section>'; return; }
    echo '<section class="card"><ul class="shifts">';
    foreach ($lessons as $n => $l) {
        $p = $mine[$l['id']] ?? []; $ok = course_done($p);
        echo '<li><div><a href="' . e(self_url('index.php', 'cursus', ['l' => $l['id']])) . '"><strong>' . ($n + 1) . '. ' . e($l['title']) . '</strong></a><span>' . (!empty($l['quiz']) ? count($l['quiz']) . ' quizvragen' : 'lezen') . '</span></div>'
           . ($ok ? '<span class="status st-ok">Afgerond</span>' : (isset($p['score']) ? '<span class="status st-open">' . (int)$p['score'] . '/' . (int)$p['total'] . '</span>' : '<span class="status">Nog te doen</span>')) . '</li>';
    }
    echo '</ul></section>';
}

function course_admin_page()
{
    $lessons = course_lessons(); $prog = course_progress(); $people = staff_users(true); $url = self_url('admin.php', 'cursus');
    echo '<h1 class="h">Cursus</h1><p class="quiet">Lessen voor het team. Zaal (FOH) en keuken (BOH) zien elk hun eigen lessen plus de lessen voor iedereen.</p>';
    // progress
    echo '<section class="card scroll"><h2 class="h2">Voortgang</h2><table class="tbl"><thead><tr><th>Medewerker</th><th>Team</th>';
    foreach ($lessons as $n => $l) echo '<th title="' . e($l['title']) . '">' . ($n + 1) . '</th>';
    echo '<th>Klaar</th></tr></thead><tbody>';
    foreach ($people as $pid => $u) {
        $t = user_team($u); $mine = $prog[$pid] ?? []; $vis = 0; $ok = 0;
        echo '<tr><td>' . e($u['name']) . '</td><td class="small">' . e(TEAMS[$t] ?? $t) . '</td>';
        foreach ($lessons as $l) {
            if (!team_sees($l['team'] ?? 'all', $t)) { echo '<td class="quiet">·</td>'; continue; }
            $vis++; $p = $mine[$l['id']] ?? []; if (course_done($p)) $ok++;
            echo '<td>' . (course_done($p) ? '<span class="status st-ok">✓</span>' : (isset($p['score']) ? '<span class="status st-open">' . (int)$p['score'] . '/' . (int)$p['total'] . '</span>' : '–')) . '</td>';
        }
        echo '<td class="num">' . $ok . '/' . $vis . '</td></tr>';
    }
    echo '</tbody></table><p class="small quiet">Kolomnummers = lesnummers hieronder. · = niet voor dit team.</p></section>';
    // lessons
    $teamOpts = function ($sel) { $o = ''; foreach (['all' => 'Iedereen'] + TEAMS as $k => $v) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . e($v) . '</option>'; return $o; };
    $form = function ($l) use ($url, $teamOpts) {
        return '<form method="post" class="form" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="course_save"><input type="hidden" name="id" value="' . e($l['id'] ?? '') . '">'
            . '<div class="row2"><div><label class="lbl">Titel</label><input class="in" name="title" required maxlength="120" value="' . e($l['title'] ?? '') . '"></div><div><label class="lbl">Voor</label><select class="in" name="team">' . $teamOpts($l['team'] ?? 'all') . '</select></div></div>'
            . '<label class="lbl">Tekst (## kop, - punt, **vet**, lege lijn = nieuwe alinea)</label><textarea class="in" name="body" rows="12">' . e($l['body'] ?? '') . '</textarea>'
            . '<label class="lbl">Quiz (per vraag: de vraag, dan * juist antwoord en - foute antwoorden; lege lijn tussen vragen; leeg = geen quiz)</label><textarea class="in mono" name="quiz" rows="8">' . e(course_quiz_to_text($l['quiz'] ?? [])) . '</textarea>'
            . '<button class="btn btn-brass">Bewaar les</button></form>';
    };
    foreach ($lessons as $n => $l) {
        echo '<section class="card"><h2 class="h2">' . ($n + 1) . '. ' . e($l['title']) . ' <span class="small quiet">· ' . e((['all' => 'Iedereen'] + TEAMS)[$l['team'] ?? 'all']) . (!empty($l['quiz']) ? ' · ' . count($l['quiz']) . ' vragen' : '') . '</span></h2>'
           . '<details><summary class="btn btn-sm btn-line">Bewerken</summary>' . $form($l) . '</details><div class="row-actions">';
        foreach (['up' => '↑ Hoger', 'down' => '↓ Lager'] as $dir => $lbl) echo '<form method="post" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="course_move"><input type="hidden" name="id" value="' . e($l['id']) . '"><input type="hidden" name="dir" value="' . $dir . '"><button class="btn btn-sm btn-line">' . $lbl . '</button></form>';
        echo '<details class="void-form"><summary class="btn btn-sm btn-line">Verwijderen</summary><form method="post" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="course_del"><input type="hidden" name="id" value="' . e($l['id']) . '"><button class="btn btn-sm btn-danger">Ja, verwijder deze les</button></form></details></div></section>';
    }
    echo '<section class="card"><h2 class="h2">Nieuwe les</h2>' . $form([]) . '</section>';
}
