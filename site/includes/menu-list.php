<?php
/**
 * menu-list.php — renders the hardcoded menu (includes/menu-data.php) with the
 * category sidebar (desktop) and the floating MENU button (mobile).
 * Set $MENU_ID_PREFIX before including (keeps anchor ids unique per page).
 * Prices are shown without the € sign (brandbook rule for menus).
 */
$MENU = require __DIR__ . '/menu-data.php';
$px = $MENU_ID_PREFIX ?? '';                 // category ids: {px}cat0 …
$sx = ($px === '' ? 'm' : $px) . 'sub';       // sub ids: msub… (menu) / tsub… (takeaway) — same as the old site
$ALLERGENS = ['Celery','Crustaceans','Egg','Fish','Gluten','Lupin','Milk','Molluscs','Mustard','Peanuts','Sesame','So2','Soyabeans','Treenuts'];
// 'non' (= not vegetarian) is not shown: the old "Mild" label on it was misleading.
$DIET = ['veg' => t('diet_veg'), 'vegan' => t('diet_vegan'), 'spicy' => t('diet_spicy'), 'medium' => t('diet_medium')];
$price = fn($p) => e($p);

$catList = [];
foreach ($MENU as $ci => $cat) {
    $cnt = 0; $subs = [];
    foreach ($cat['subs'] as $sub) {
        $cnt += count($sub['items']);
        if ($sub['items'] && $sub['name'] !== '') $subs[] = ['name' => $sub['name'], 'id' => $sx . $ci . '_' . md5($sub['name'])];
    }
    $catList[] = ['ci' => $ci, 'name' => $cat['name'], 'count' => $cnt, 'subs' => $subs];
}
?>
  <div class="menu-layout">
    <aside class="menu-side">
      <p class="label"><?= e(t('menu_label')) ?></p>
      <nav class="menu-side-nav" aria-label="<?= e(t('menu_label')) ?>">
        <?php foreach ($catList as $i => $c): ?>
          <a href="#<?= $px ?>cat<?= $c['ci'] ?>" class="side-cat <?= $i === 0 ? 'active' : '' ?>" data-cat="<?= $px ?>cat<?= $c['ci'] ?>"><span><?= e($c['name']) ?></span><span class="count"><?= $c['count'] ?></span></a>
          <?php if ($c['subs']): ?><div class="side-subs"><?php foreach ($c['subs'] as $sn): ?><a href="#<?= e($sn['id']) ?>" class="side-sub" data-cat="<?= $px ?>cat<?= $c['ci'] ?>"><?= e($sn['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <p class="side-note"><?= e(t('allergy_note')) ?></p>
    </aside>
    <div class="menu-items">
  <?php foreach ($MENU as $ci => $cat): ?>
    <section id="<?= $px ?>cat<?= $ci ?>" class="menu-cat cat-block">
      <header class="menu-cat-head">
        <h2><?php if (!empty($cat['kanji'])): ?><span class="cat-kanji" lang="ja"><?= e($cat['kanji']) ?></span><?php endif; ?><?= e($cat['name']) ?></h2>
        <?php if ($cat['description'] !== ''): ?><p class="label"><?= e($cat['description']) ?></p><?php endif; ?>
      </header>
      <?php foreach ($cat['subs'] as $sub): ?>
        <?php if ($sub['name'] !== ''): ?>
          <div class="menu-sub" id="<?= $sx . $ci ?>_<?= md5($sub['name']) ?>">
            <h3><?= e($sub['name']) ?></h3>
            <?php if ($sub['description'] !== ''): ?><p><?= e($sub['description']) ?></p><?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="dish-list">
        <?php foreach ($sub['items'] as $it): ?>
          <div class="dish<?= !empty($it['sold_out']) ? ' is-out' : '' ?>">
            <?php if (!empty($it['image'])): ?><img class="dish-thumb" src="<?= e(asset($it['image'])) ?>" alt="<?= e($it['name']) ?>" loading="lazy"><?php endif; ?>
            <div class="dish-main">
              <div class="dish-head">
                <span class="dish-name"><?= e($it['name']) ?></span>
                <?php foreach ($it['tags'] ?? [] as $tag): ?><span class="tag tag-<?= e($tag) ?>"><?= e(t('tag_' . $tag, $tag)) ?></span><?php endforeach; ?>
                <?php foreach ($it['icons'] ?? [] as $ic) if (isset($DIET[$ic])) echo '<span class="tag tag-' . e($ic) . '">' . e($DIET[$ic]) . '</span>'; ?>
                <span class="dish-dots" aria-hidden="true"></span>
                <?php if (!empty($it['sold_out'])): ?><span class="tag tag-out"><?= e(t('sold_out')) ?></span><?php endif; ?>
                <span class="price"><?php if (!empty($it['discount'])): ?><s><?= $price($it['price']) ?></s> <?= $price($it['discount']) ?><?php else: ?><?= $price($it['price']) ?><?php endif; ?></span>
              </div>
              <?php foreach (['desc' => '', 'desc2' => ' dish-desc2', 'desc3' => ' dish-desc3'] as $dk => $cls): if (trim($it[$dk] ?? '') === '') continue; ?>
                <p class="dish-desc<?= $cls ?>"><?= e($it[$dk]) ?></p>
              <?php endforeach; ?>
              <?php if (is_array($it['allergen_keys'] ?? null)): ?>
                <p class="allergens"><span class="label"><?= e(t('allergens')) ?></span> <?= $it['allergen_keys'] ? e(implode(' · ', allergen_names($it['allergen_keys']))) : e(t('allergens_none')) ?></p>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
      <p class="menu-foot"><?= e(t('allergy_note')) ?></p>
    </div>
  </div>

  <!-- mobile category menu -->
  <button type="button" class="menu-fab" onclick="catOpen()"><?= icon('list', 18) ?><span><?= e(t('menu_label')) ?></span></button>
  <div class="sheet" id="catSheet" aria-hidden="true">
    <div class="sheet-head"><span class="label"><?= e(t('menu_label')) ?></span><button type="button" onclick="catClose()" aria-label="<?= e(t('close_menu')) ?>"><?= icon('close', 22) ?></button></div>
    <nav class="sheet-nav">
      <?php foreach ($catList as $c): ?>
        <a href="#<?= $px ?>cat<?= $c['ci'] ?>" class="sheet-cat" onclick="catClose()"><span><?= e($c['name']) ?></span><span class="count"><?= $c['count'] ?></span></a>
        <?php foreach ($c['subs'] as $sn): ?><a href="#<?= e($sn['id']) ?>" class="sheet-sub" onclick="catClose()"><?= e($sn['name']) ?></a><?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="sheet-backdrop" id="catBackdrop" onclick="catClose()"></div>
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
function catOpen(){ document.getElementById('catSheet').classList.add('open'); document.getElementById('catBackdrop').classList.add('show'); document.body.style.overflow='hidden'; }
function catClose(){ document.getElementById('catSheet').classList.remove('open'); document.getElementById('catBackdrop').classList.remove('show'); document.body.style.overflow=''; }
</script>
