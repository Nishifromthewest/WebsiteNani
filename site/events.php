<?php
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/order-lib.php';
require __DIR__ . '/includes/events-store.php';
$csrf = order_session();
$L = LANG; $err = ''; $sent = false; $v = [];
$f = fn($k, $max = 200) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = ['type' => $f('type', 20), 'date' => $f('date', 10), 'time' => $f('time', 5), 'guests' => $f('guests', 4), 'name' => $f('name', 100),
          'email' => $f('email', 150), 'phone' => $f('phone', 40), 'budget' => $f('budget', 60), 'diet' => $f('diet', 300), 'message' => $f('message', 1500)];
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) $err = t('ev_err_session');
    elseif (!empty($_POST['website'])) $err = t('ev_err_session');
    elseif (!isset(EVENT_TYPES[$v['type']]) || $v['name'] === '' || $v['email'] === '' || $v['phone'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['date']) || (int)$v['guests'] < 1) $err = t('ev_err_fields');
    elseif ($v['date'] < date('Y-m-d')) $err = t('ev_err_date');
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = t('ev_err_email');
    elseif (!events_rate_ok()) $err = t('ev_err_rate');
    else {
        $ev = ['id' => 'EV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2))), 'created' => date('c'), 'lang' => $L, 'status' => 'new', 'note' => ''] + $v + ['guests' => (int)$v['guests']];
        events_update(function ($d) use ($ev) { $d[] = $ev; return $d; });
        events_rate_ok(true);
        // Let the owner know (best effort; the request is saved either way)
        @include_once __DIR__ . '/includes/mail-config.php';
        if (defined('MAIL')) {
            $txt = "Nieuwe aanvraag groepen & events\n\n" . EVENT_TYPES[$ev['type']]['nl'] . "\n" . $ev['date'] . ' ' . $ev['time'] . ' · ' . $ev['guests'] . " personen\n" . $ev['name'] . ' · ' . $ev['phone'] . ' · ' . $ev['email'] . "\nBudget: " . $ev['budget'] . "\nDieet/allergieën: " . $ev['diet'] . "\n\n" . $ev['message'] . "\n\nBeheer: /staff/admin.php?p=events";
            foreach (MAIL['order_notify'] as $to) postmark_send($to, 'Aanvraag ' . EVENT_TYPES[$ev['type']]['nl'] . ' · ' . $ev['guests'] . ' p. · ' . $ev['date'], $txt, nl2br(e($txt)), $ev['email']);
        }
        $sent = true; $v = [];
    }
}

$PAGE_KEY   = 'events';
$PAGE_TITLE = t('nav_events') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('ev_desc');
require __DIR__ . '/includes/header.php';
echo page_head(t('ev_eyebrow'), t('ev_title'), t('ev_sub'), '<div class="btn-row"><a class="btn btn-brass" href="#aanvraag">' . e(t('ev_cta')) . '</a></div>');
$opts = ['group' => ['kanji' => '宴', 'title' => 'ev_group', 'text' => 'ev_group_t'], 'private' => ['kanji' => '貸切', 'title' => 'ev_private', 'text' => 'ev_private_t'], 'catering' => ['kanji' => '出前', 'title' => 'ev_catering', 'text' => 'ev_catering_t']];
?>
<section class="section"><div class="container">
  <div class="ev-grid">
    <?php $i = 0; foreach ($opts as $k => $o): $i++; ?>
      <article class="ev-card ev-<?= $i ?>">
        <span class="ev-kanji" lang="ja"><?= e($o['kanji']) ?></span>
        <span class="label ev-reading"><?= e(t($o['title'] . '_r')) ?></span>
        <h2 class="h3"><?= e(t($o['title'])) ?></h2>
        <p><?= e(t($o['text'])) ?></p>
        <a class="btn-text" href="?type=<?= e($k) ?>#aanvraag"><?= e(t('ev_ask')) ?> →</a>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="howto-note"><?= e(t('ev_note')) ?></p>
</div></section>

<section class="section paper" id="aanvraag"><div class="container ev-form-wrap">
  <div>
    <p class="label"><?= e(t('ev_form_eyebrow')) ?></p>
    <h2 class="h1"><?= e(t('ev_form_title')) ?></h2>
    <p><?= e(t('ev_form_sub')) ?></p>
    <p class="small"><?= e(t('ev_or_call')) ?> <a href="<?= tel(SITE['phone1']) ?>"><?= e(SITE['phone1']) ?></a> · <a href="mailto:<?= e(SITE['email']) ?>"><?= e(SITE['email']) ?></a></p>
  </div>
  <div>
  <?php if ($sent): ?>
    <div class="ev-thanks" role="status"><?= mon(56, BRAND['black'], BRAND['canvas'], '') ?><h3 class="h2"><?= e(t('ev_thanks_title')) ?></h3><p><?= e(t('ev_thanks_text')) ?></p></div>
  <?php else: ?>
    <?php if ($err): ?><p class="ol-error" role="alert"><?= e($err) ?></p><?php endif; ?>
    <form method="post" action="#aanvraag" class="ol-checkout ev-form" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="ol-f"><label><?= e(t('ev_f_type')) ?> <span class="req">*</span></label><div class="ol-radios">
        <?php $sel = $v['type'] ?? ($_GET['type'] ?? 'group'); foreach (EVENT_TYPES as $k => $n): ?>
          <label class="ol-radio"><input type="radio" name="type" value="<?= e($k) ?>"<?= $k === $sel ? ' checked' : '' ?>> <?= e($n[$L] ?? $n['en']) ?></label>
        <?php endforeach; ?>
      </div></div>
      <div class="ol-f2"><div class="ol-f"><label for="ev-date"><?= e(t('ev_f_date')) ?> <span class="req">*</span></label><input id="ev-date" class="input" type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date'] ?? '') ?>" required></div>
        <div class="ol-f"><label for="ev-time"><?= e(t('ev_f_time')) ?></label><input id="ev-time" class="input" type="time" name="time" value="<?= e($v['time'] ?? '') ?>"></div></div>
      <div class="ol-f2"><div class="ol-f"><label for="ev-guests"><?= e(t('ev_f_guests')) ?> <span class="req">*</span></label><input id="ev-guests" class="input" type="number" name="guests" min="1" max="999" value="<?= e($v['guests'] ?? '') ?>" required></div>
        <div class="ol-f"><label for="ev-budget"><?= e(t('ev_f_budget')) ?></label><input id="ev-budget" class="input" name="budget" maxlength="60" value="<?= e($v['budget'] ?? '') ?>" placeholder="<?= e(t('ev_f_budget_ph')) ?>"></div></div>
      <div class="ol-f"><label for="ev-name"><?= e(t('f_name')) ?> <span class="req">*</span></label><input id="ev-name" class="input" name="name" maxlength="100" autocomplete="name" value="<?= e($v['name'] ?? '') ?>" required></div>
      <div class="ol-f2"><div class="ol-f"><label for="ev-email"><?= e(t('f_email')) ?> <span class="req">*</span></label><input id="ev-email" class="input" type="email" name="email" maxlength="150" autocomplete="email" value="<?= e($v['email'] ?? '') ?>" required></div>
        <div class="ol-f"><label for="ev-phone"><?= e(t('f_phone')) ?> <span class="req">*</span></label><input id="ev-phone" class="input" type="tel" name="phone" maxlength="40" autocomplete="tel" value="<?= e($v['phone'] ?? '') ?>" required></div></div>
      <div class="ol-f"><label for="ev-diet"><?= e(t('ev_f_diet')) ?></label><input id="ev-diet" class="input" name="diet" maxlength="300" value="<?= e($v['diet'] ?? '') ?>" placeholder="<?= e(t('ev_f_diet_ph')) ?>"></div>
      <div class="ol-f"><label for="ev-msg"><?= e(t('ev_f_msg')) ?></label><textarea id="ev-msg" class="input" name="message" rows="4" maxlength="1500" placeholder="<?= e(t('ev_f_msg_ph')) ?>"><?= e($v['message'] ?? '') ?></textarea></div>
      <button class="btn btn-brass btn-block"><?= e(t('ev_send')) ?></button>
      <p class="small"><?= e(t('ev_privacy')) ?></p>
    </form>
  <?php endif; ?>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
