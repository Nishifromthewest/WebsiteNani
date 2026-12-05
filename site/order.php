<?php
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/order-lib.php';
$PAGE_KEY   = 'order';
if (!ORDER['enabled']) $PAGE_NOINDEX = true;   // closed page: keep it out of search results until ordering is on
$PAGE_THEME = 'paper';
$PAGE_TITLE = t('nav_order') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('order_desc');
$ord = ordering_open();
require __DIR__ . '/includes/header.php';
echo page_head(t('order_eyebrow'), t('order_title'), t('order_sub'));
?>

<?php if (ORDER['enabled'] && !$ord['open_now']): ?>
<div class="notice" role="status"><div class="container">
  <?= icon('clock', 22) ?>
  <div class="notice-text">
    <strong><?= e(t('order_offline_title')) ?></strong>
    <span><?= e(t('order_offline_msg')) ?></span>
  </div>
  <a href="<?= e(url('contact')) ?>" class="btn-text"><?= e(t('opening_hours')) ?> <?= icon('arrow-r', 16) ?></a>
</div></div>
<?php endif; ?>

<section class="section paper"><div class="container">
<?php if (!ORDER['enabled']): ?>
  <div class="center" style="padding:50px 0"><h2><?= e(t('closed_message', ORDER['closed_message'])) ?></h2></div>
<?php else:
  $grouped = [];
  foreach (order_items() as $it) $grouped[$it['cat']][$it['sub']][] = $it;
?>
  <div class="menu-layout ol-layout<?= $ord['can_order'] ? '' : ' ol-closed' ?>" data-can-order="<?= $ord['can_order'] ? '1' : '0' ?>">
    <aside class="menu-side" id="olSide">
      <p class="label"><?= e(t('menu_label')) ?></p>
      <nav class="menu-side-nav">
        <?php $first = true; foreach ($grouped as $catName => $subs): $catCount = array_sum(array_map('count', $subs)); ?>
          <a href="#ocat<?= md5($catName) ?>" class="side-cat <?= $first ? 'active' : '' ?>" data-cat="ocat<?= md5($catName) ?>"><span><?= e($catName) ?></span><span class="count"><?= $catCount ?></span></a>
          <?php $subNames = array_values(array_filter(array_keys($subs), fn($s) => $s !== '')); if ($subNames): ?>
            <div class="side-subs"><?php foreach ($subNames as $sn): ?><a href="#osub<?= md5($catName . '|' . $sn) ?>" class="side-sub" data-cat="ocat<?= md5($catName) ?>"><?= e($sn) ?></a><?php endforeach; ?></div>
          <?php endif; ?>
        <?php $first = false; endforeach; ?>
      </nav>
    </aside>

    <div class="menu-items">
      <?php foreach ($grouped as $catName => $subs): ?>
        <div id="ocat<?= md5($catName) ?>" class="menu-cat cat-block">
          <header class="menu-cat-head"><h2><?= e($catName) ?></h2></header>
          <?php foreach ($subs as $subName => $dishes): ?>
            <?php if ($subName !== ''): ?><div class="menu-sub" id="osub<?= md5($catName . '|' . $subName) ?>"><h3><?= e($subName) ?></h3></div><?php endif; ?>
            <div class="dish-list">
            <?php foreach ($dishes as $it): ?>
              <div class="dish ol-dish" data-key="<?= e($it['key']) ?>" data-name="<?= e($it['name']) ?>" data-price="<?= e($it['price']) ?>" data-cat="<?= e($it['cat']) ?>" data-sub="<?= e($it['sub']) ?>">
                <?php if ($it['image']): ?><img class="dish-thumb" src="<?= e(asset($it['image'])) ?>" alt="<?= e($it['name']) ?>" loading="lazy"><?php endif; ?>
                <div class="dish-main">
                  <div class="dish-head"><span class="dish-name"><?= e($it['name']) ?></span><span class="dish-dots" aria-hidden="true"></span><span class="price"><?= e(number_format((float)$it['price'], 2, '.', '')) ?></span></div>
                  <?php if ($it['desc'] !== ''): ?><p class="dish-desc"><?= e($it['desc']) ?></p><?php endif; ?>
                  <div class="ol-add">
                    <div class="ol-qty" data-key="<?= e($it['key']) ?>">
                      <button type="button" class="ol-minus" aria-label="<?= e(t('decrease')) ?>"><?= icon('minus', 16) ?></button>
                      <span class="ol-num">0</span>
                      <button type="button" class="ol-plus" aria-label="<?= e(t('increase')) ?>"><?= icon('plus', 16) ?></button>
                    </div>
                    <button type="button" class="btn btn-dark btn-sm ol-addbtn"><?= e(t('add')) ?></button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <button type="button" class="menu-fab menu-fab--order" id="olMenuFab" onclick="olOpenMenu()"><?= icon('list', 18) ?><span><?= e(t('menu_label')) ?></span></button>
  <div class="sheet" id="olMenuPanel">
    <div class="sheet-head"><span class="label"><?= e(t('menu_label')) ?></span><button type="button" onclick="olCloseMenu()" aria-label="<?= e(t('close_menu')) ?>"><?= icon('close', 22) ?></button></div>
    <nav class="sheet-nav">
      <?php foreach ($grouped as $catName => $subs): ?>
        <a href="#ocat<?= md5($catName) ?>" class="sheet-cat" onclick="olCloseMenu()"><span><?= e($catName) ?></span><span class="count"><?= array_sum(array_map('count', $subs)) ?></span></a>
        <?php foreach (array_filter(array_keys($subs), fn($s) => $s !== '') as $sn): ?><a href="#osub<?= md5($catName . '|' . $sn) ?>" class="sheet-sub" onclick="olCloseMenu()"><?= e($sn) ?></a><?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="sheet-backdrop" id="olMenuBackdrop" onclick="olCloseMenu()"></div>

  <button type="button" class="ol-cart-fab" id="olCartFab" onclick="olOpenCart()">
    <?= icon('bag', 20) ?>
    <span class="ol-cart-count" id="olCartCount">0</span>
    <span class="ol-cart-label"><?= e(t('view_cart')) ?></span>
  </button>
  <div class="ol-cart-panel" id="olCartPanel" aria-label="<?= e(t('your_cart')) ?>">
    <div class="ol-cart-head"><h3><?= e(t('your_cart')) ?></h3><button type="button" class="ol-cart-close" onclick="olCloseCart()" aria-label="<?= e(t('close_menu')) ?>"><?= icon('close', 22) ?></button></div>
    <div class="ol-cart-body" id="olCartBody"></div>
    <div class="ol-cart-foot">
      <div class="ol-cart-totalrow"><span><?= e(t('total')) ?></span><span id="olCartTotal">€0.00</span></div>
      <a href="<?= e(url('checkout')) ?>" class="btn btn-brass btn-block" id="olCheckoutBtn"><?= e(t('checkout')) ?> <?= icon('arrow-r', 16) ?></a>
    </div>
  </div>
  <div class="ol-cart-backdrop" id="olCartBackdrop" onclick="olCloseCart()"></div>
<?php endif; ?>
</div></section>

<script>
(function(){
  function activate(id){ document.querySelectorAll('.side-cat').forEach(function(a){ a.classList.toggle('active', a.dataset.cat===id); }); }
  document.querySelectorAll('.side-cat,.side-sub,.sheet-cat,.sheet-sub').forEach(function(a){
    a.addEventListener('click',function(e){ var h=this.getAttribute('href'); if(!h||h[0]!=='#')return; e.preventDefault();
      var el=document.querySelector(h); if(!el)return; window.scrollTo({top:el.getBoundingClientRect().top+pageYOffset-96,behavior:'smooth'}); });
  });
  var blocks=[].slice.call(document.querySelectorAll('.cat-block'));
  addEventListener('scroll',function(){ var pos=pageYOffset+140,cur=null; blocks.forEach(function(b){ if(b.offsetTop<=pos)cur=b.id; }); if(cur)activate(cur); },{passive:true});
})();
function olOpenMenu(){ document.getElementById('olMenuPanel').classList.add('open'); document.getElementById('olMenuBackdrop').classList.add('show'); document.body.style.overflow='hidden'; }
function olCloseMenu(){ document.getElementById('olMenuPanel').classList.remove('open'); document.getElementById('olMenuBackdrop').classList.remove('show'); document.body.style.overflow=''; }
</script>
<script>var OL_T = <?= json_encode(['empty' => t('cart_empty'), 'remove' => t('remove'), 'added' => t('added'), 'add' => t('add')], JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= BASE ?>/assets/cart.js?v=<?= v('assets/cart.js') ?>"></script>
<script>
var OL_CAN_ORDER = <?= $ord['can_order'] ? 'true' : 'false' ?>;
document.querySelectorAll('.ol-dish').forEach(function(d){
  var key=d.dataset.key, dish={key:key,name:d.dataset.name,price:d.dataset.price,cat:d.dataset.cat,sub:d.dataset.sub};
  d.querySelector('.ol-plus').addEventListener('click',function(){ if(!OL_CAN_ORDER) return; olSetQty(dish, olQtyOf(key)+1); });
  d.querySelector('.ol-minus').addEventListener('click',function(){ if(!OL_CAN_ORDER) return; olSetQty(dish, olQtyOf(key)-1); });
  d.querySelector('.ol-addbtn').addEventListener('click',function(){
    if(!OL_CAN_ORDER) return;
    olSetQty(dish, olQtyOf(key)+1);
    var b=this; b.textContent=OL_T.added; b.classList.add('is-added');
    setTimeout(function(){ b.textContent=OL_T.add; b.classList.remove('is-added'); },900);
  });
});
olRender();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
