<?php
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/order-lib.php';
$csrf = order_session();

// ---------- AJAX: coupon check / place order ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) { echo json_encode(['ok' => false, 'msg' => 'Your session expired — please reload the page.']); exit; }
    if (($_POST['action'] ?? '') === 'coupon') {
        $c = order_coupon($_POST['code'] ?? '');
        echo json_encode($c['ok'] ? ['ok' => true, 'type' => $c['type'], 'value' => $c['value'], 'code' => $c['code']] : ['ok' => false, 'msg' => $c['msg']]);
        exit;
    }
    $res = order_place($_POST);
    if (!$res['ok']) { echo json_encode(['ok' => false, 'msg' => $res['msg']]); exit; }
    $_SESSION['last_order'] = $res['order'];
    echo json_encode(['ok' => true, 'redirect' => url('order-thankyou')]);
    exit;
}

$PAGE_NOINDEX = true;
$PAGE_KEY   = 'order';
$PAGE_THEME = 'paper';
$PAGE_TITLE = t('checkout_title') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('order_desc');
$ord = ordering_open();
$showCoupon = ORDER['discount_enabled'] && ORDER['coupons'];
require __DIR__ . '/includes/header.php';
?>
<section class="section paper"><div class="container ol-checkout">
<?php if (!ORDER['enabled']): ?>
  <div class="empty-state"><h2 class="h2"><?= e(t('closed_message', ORDER['closed_message'])) ?></h2></div>
<?php elseif (!$ord['open_now']): ?>
  <div class="empty-state">
    <?= mon(64, BRAND['black'], BRAND['canvas'], '') ?>
    <h2 class="h2"><?= e(t('order_offline_title')) ?></h2>
    <p><?= e(t('order_offline_msg')) ?></p>
    <a href="<?= e(url('menu')) ?>" class="btn btn-dark"><?= e(t('view_menu')) ?></a>
  </div>
<?php else: ?>
  <p class="label">NANI · <?= e(t('order_online')) ?></p>
  <h1 class="h1 ol-co-title"><?= e(t('checkout_title')) ?></h1>
  <div class="ol-co-grid">
    <div class="ol-co-summary">
      <h2 class="h3"><?= e(t('your_cart')) ?></h2>
      <div id="coItems" class="ol-co-items"></div>
      <?php if ($showCoupon): ?>
      <div class="ol-coupon">
        <input type="text" id="coCoupon" class="input" placeholder="<?= e(t('f_coupon')) ?>" aria-label="<?= e(t('f_coupon')) ?>">
        <button type="button" class="btn btn-dark-line btn-sm" onclick="coApplyCoupon()"><?= e(t('apply')) ?></button>
      </div>
      <div id="coCouponMsg" class="ol-coupon-msg"></div>
      <?php endif; ?>
      <div class="ol-co-totals">
        <div class="row"><span><?= e(t('subtotal')) ?></span><span id="coSubtotal">€0.00</span></div>
        <div class="row" id="coDiscountRow" style="display:none"><span><?= e(t('discount')) ?></span><span id="coDiscount">−€0.00</span></div>
        <div class="row" id="coDeliveryRow" style="display:none"><span><?= e(t('delivery')) ?></span><span id="coDelivery">€0.00</span></div>
        <div class="row total"><span><?= e(t('total')) ?></span><span id="coTotal">€0.00</span></div>
      </div>
    </div>

    <div class="ol-co-form">
      <h2 class="h3"><?= e(t('your_details')) ?></h2>
      <form id="coForm" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="cart" id="coCartField">
        <input type="hidden" name="coupon" id="coCouponField">
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="ol-f"><label for="f-name"><?= e(t('f_name')) ?> <span class="req">*</span></label><input id="f-name" name="name" class="input" maxlength="100" autocomplete="name" required></div>
        <div class="ol-f2">
          <div class="ol-f"><label for="f-email"><?= e(t('f_email')) ?> <span class="req">*</span></label><input id="f-email" name="email" type="email" class="input" maxlength="150" autocomplete="email" required></div>
          <div class="ol-f"><label for="f-phone"><?= e(t('f_phone')) ?> <span class="req">*</span></label><input id="f-phone" name="phone" type="tel" class="input" maxlength="40" autocomplete="tel" required></div>
        </div>

        <div class="ol-f"><label><?= e(t('f_type')) ?> <span class="req">*</span></label>
          <div class="ol-radios" id="coTypes">
            <?php $f = true; foreach (ORDER['order_types'] as $k => $lbl): ?>
              <label class="ol-radio"><input type="radio" name="order_type" value="<?= e($k) ?>" <?= $f ? 'checked' : '' ?> onchange="coRecalc()"> <?= e(t('type_' . $k, $lbl)) ?></label>
            <?php $f = false; endforeach; ?>
          </div>
        </div>

        <div class="ol-f" data-grp="delivery"><label for="f-a1"><?= e(t('f_addr1')) ?> <span class="req">*</span></label><input id="f-a1" name="address1" class="input" maxlength="200" autocomplete="address-line1" data-req-delivery></div>
        <div class="ol-f" data-grp="delivery"><label for="f-a2"><?= e(t('f_addr2')) ?></label><input id="f-a2" name="address2" class="input" maxlength="200" autocomplete="address-line2"></div>
        <div class="ol-f" data-grp="delivery"><label for="coPostcode"><?= e(t('f_postcode')) ?> <span class="req">*</span></label>
          <input name="postcode" id="coPostcode" class="input" maxlength="20" autocomplete="postal-code" oninput="coRecalc()" data-req-delivery>
          <p class="ol-hint" id="coDeliveryHint" style="display:none"></p>
        </div>

        <?php if (ORDER['spicy_levels']): ?>
        <div class="ol-f"><label><?= e(t('f_spicy')) ?></label>
          <div class="ol-radios">
            <?php $f = true; foreach (ORDER['spicy_levels'] as $k => $lbl): ?>
              <label class="ol-radio"><input type="radio" name="spicy" value="<?= e($k) ?>" <?= $f ? 'checked' : '' ?>> <?= e(t('spicy_' . $k, $lbl)) ?></label>
            <?php $f = false; endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="ol-f"><label for="f-notes"><?= e(t('f_notes')) ?></label><textarea id="f-notes" name="instructions" class="input" rows="3" maxlength="1000" placeholder="<?= e(t('f_notes_ph')) ?>"></textarea></div>

        <div class="ol-readymsg" id="coReadyMsg"></div>
        <div id="coError" class="ol-error" style="display:none"></div>
        <p class="small quiet"><a href="<?= e(url('privacy')) ?>"><?= e(t('co_privacy')) ?></a></p>
        <button type="submit" class="btn btn-brass btn-block" id="coSubmit"><?= e(t('place_order')) ?></button>
        <a href="<?= e(url('order')) ?>" class="btn-text btn-back"><?= icon('arrow-l', 16) ?> <?= e(t('back_to_menu')) ?></a>
      </form>
    </div>
  </div>

  <div class="ol-timebox" id="coTimebox">
    <div><span class="label"><?= e(t('time_now')) ?></span><strong id="coNow">--:--:--</strong></div>
    <div><span class="label"><?= e(t('ready_by')) ?></span><strong id="coReadyBy">--:--:--</strong></div>
  </div>
<?php endif; ?>
</div></section>

<script src="<?= BASE ?>/assets/cart.js?v=<?= v('assets/cart.js') ?>"></script>
<script>
var READY_MIN = <?= (int)ORDER['ready_minutes'] ?>;
var SRV_EPOCH = <?= time() * 1000 ?>, SRV_TZ = 'Europe/Brussels', SRV_LOAD = Date.now();
var DELIVERY_DEFAULT = <?= json_encode((string)ORDER['delivery_default']) ?>;
var DELIVERY_RATES = <?= json_encode((object)ORDER['delivery_rates']) ?>;
var CSRF = <?= json_encode($csrf) ?>;
var CO_T = <?= json_encode(['ready' => t('ready_msg'), 'place' => t('place_order'), 'placing' => t('placing'), 'empty' => t('cart_empty_link'), 'add' => t('add_items')], JSON_UNESCAPED_UNICODE) ?>;
var appliedCoupon = null;
function srvNow(){ return new Date(SRV_EPOCH + (Date.now() - SRV_LOAD)); }
function pad(n){ return (n < 10 ? '0' : '') + n; }
function srvParts(d){
  try { var p = {}; new Intl.DateTimeFormat('en-GB', {timeZone:SRV_TZ, hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false}).formatToParts(d).forEach(function(x){ p[x.type] = x.value; });
        return {h:p.hour || '00', m:p.minute || '00', s:p.second || '00'}; }
  catch(e){ return {h:pad(d.getHours()), m:pad(d.getMinutes()), s:pad(d.getSeconds())}; }
}
function coRenderItems(){
  var c = olGetCart(), html = '', any = false;
  for (var k in c){ any = true; var it = c[k];
    html += '<div class="ol-co-item"><div><div class="nm">' + olEsc(it.name) + '</div><div class="ct">' + olEsc(it.cat) + (it.sub ? ' · ' + olEsc(it.sub) : '') + '</div></div>' +
      '<div class="ln">' + olEur(it.price) + ' × ' + it.qty + '<br><strong>' + olEur(it.price * it.qty) + '</strong></div></div>';
  }
  if (!any) html = '<p class="ol-empty">' + olEsc(CO_T.empty) + ' <a href="<?= e(url('order')) ?>">' + olEsc(CO_T.add) + '</a></p>';
  document.getElementById('coItems').innerHTML = html;
}
function coSubtotal(){ var c = olGetCart(), s = 0; for (var k in c) s += c[k].price * c[k].qty; return s; }
function coDeliveryFor(pc){
  pc = (pc || '').trim().toLowerCase();
  for (var code in DELIVERY_RATES) if (code.toLowerCase() === pc) return parseFloat(DELIVERY_RATES[code]);
  return DELIVERY_DEFAULT === '' ? 0 : parseFloat(DELIVERY_DEFAULT);
}
function coIsDelivery(){ var t = document.querySelector('input[name="order_type"]:checked'); return t && t.value === 'delivery'; }
function coRecalc(){
  var sub = coSubtotal(), disc = 0;
  if (appliedCoupon) disc = appliedCoupon.type === 'fixed' ? Math.min(appliedCoupon.value, sub) : Math.min(sub, Math.round(sub * appliedCoupon.value) / 100);
  var isDel = coIsDelivery(), pc = (document.getElementById('coPostcode') || {}).value || '';
  var deliv = isDel ? coDeliveryFor(pc) : 0;
  document.getElementById('coSubtotal').textContent = olEur(sub);
  var dr = document.getElementById('coDiscountRow'); if (disc > 0){ dr.style.display = ''; document.getElementById('coDiscount').textContent = '−' + olEur(disc); } else dr.style.display = 'none';
  var vr = document.getElementById('coDeliveryRow'); if (deliv > 0){ vr.style.display = ''; document.getElementById('coDelivery').textContent = olEur(deliv); } else vr.style.display = 'none';
  document.getElementById('coTotal').textContent = olEur(Math.max(0, sub - disc + deliv));
  var hint = document.getElementById('coDeliveryHint');
  if (hint){ if (isDel && pc.trim() !== '' && deliv > 0){ hint.style.display = ''; hint.textContent = 'Delivery charge of ' + olEur(deliv) + ' will be applied to your order based on your location.'; } else hint.style.display = 'none'; }
  document.querySelectorAll('[data-grp="delivery"]').forEach(function(el){ el.style.display = isDel ? '' : 'none'; });
  document.querySelectorAll('[data-req-delivery]').forEach(function(el){ el.required = isDel; });
}
function coApplyCoupon(){
  var code = (document.getElementById('coCoupon').value || '').trim(), msg = document.getElementById('coCouponMsg');
  appliedCoupon = null; document.getElementById('coCouponField').value = '';
  if (code === ''){ msg.textContent = ''; coRecalc(); return; }
  var fd = new FormData(); fd.append('csrf', CSRF); fd.append('action', 'coupon'); fd.append('code', code);
  fetch(window.location.pathname, {method:'POST', body:fd, credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(r){
    if (r.ok){ appliedCoupon = r; document.getElementById('coCouponField').value = r.code; msg.className = 'ol-coupon-msg ok'; msg.textContent = 'Coupon applied: ' + (r.type === 'fixed' ? olEur(r.value) : r.value + '% off'); }
    else { msg.className = 'ol-coupon-msg err'; msg.textContent = r.msg || 'Invalid code.'; }
    coRecalc();
  }).catch(function(){ msg.className = 'ol-coupon-msg err'; msg.textContent = 'Could not check the code. Please try again.'; });
}
function coClock(){
  var now = srvNow(), rp = srvParts(new Date(now.getTime() + READY_MIN * 60000)), np = srvParts(now);
  var ne = document.getElementById('coNow'), re = document.getElementById('coReadyBy');
  if (ne) ne.textContent = np.h + ':' + np.m + ':' + np.s;
  if (re) re.textContent = rp.h + ':' + rp.m + ':' + rp.s;
  var rm = document.getElementById('coReadyMsg'), form = document.getElementById('coForm');
  if (rm){ if (form && form.checkValidity()){ rm.style.display = 'block'; rm.textContent = CO_T.ready.replace('{time}', rp.h + ':' + rp.m).replace('{min}', READY_MIN); } else rm.style.display = 'none'; }
}
function coShowErr(m){ var e = document.getElementById('coError'); e.style.display = 'block'; e.textContent = m; e.scrollIntoView({behavior:'smooth', block:'center'}); }
document.addEventListener('DOMContentLoaded', function(){
  var form = document.getElementById('coForm'); if (!form) return;
  coRenderItems(); coRecalc(); coClock(); setInterval(coClock, 1000);
  form.addEventListener('input', coClock);
  form.addEventListener('submit', function(e){
    e.preventDefault();
    if (!form.checkValidity()){ form.reportValidity(); return; }
    var c = olGetCart(), arr = []; for (var k in c) arr.push({key:k, qty:c[k].qty});
    if (!arr.length){ coShowErr('Your cart is empty.'); return; }
    document.getElementById('coCartField').value = JSON.stringify(arr);
    var btn = document.getElementById('coSubmit'); btn.disabled = true; btn.textContent = CO_T.placing;
    var reset = function(){ btn.disabled = false; btn.textContent = CO_T.place; };
    fetch(window.location.pathname, {method:'POST', body:new FormData(form), credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(res){
      if (res.ok){ try { localStorage.removeItem(OL_KEY); } catch(e){} window.location.href = res.redirect; }
      else { coShowErr(res.msg || 'Something went wrong.'); reset(); }
    }).catch(function(){ coShowErr('Network error. Please try again, or call us on <?= e(SITE['phone1']) ?>.'); reset(); });
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
