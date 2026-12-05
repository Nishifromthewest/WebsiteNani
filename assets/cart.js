/* cart.js — the shopping cart lives in the visitor's browser (localStorage).
   Only dish ids + quantities are sent at checkout; the server sets the prices. */
var OL_KEY = 'nani_cart_v2';
var OL_T = window.OL_T || {empty:'Nothing here yet. Start with a small plate.', remove:'Remove'};
function olEsc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function olGetCart(){ try { return JSON.parse(localStorage.getItem(OL_KEY)) || {}; } catch(e){ return {}; } }
function olSaveCart(c){ try { localStorage.setItem(OL_KEY, JSON.stringify(c)); } catch(e){} olRender(); }
function olEur(n){ return '€' + (Math.round(n * 100) / 100).toFixed(2); }
function olQtyOf(key){ var c = olGetCart(); return c[key] ? c[key].qty : 0; }
function olSetQty(dish, qty){
  var c = olGetCart(), k = dish.key; qty = Math.max(0, Math.min(50, qty));
  if (qty === 0) delete c[k];
  else if (c[k]) c[k].qty = qty;
  else c[k] = {key:k, name:dish.name, price:parseFloat(dish.price), cat:dish.cat, sub:dish.sub, qty:qty};
  olSaveCart(c);
}
function olChange(key, delta){ var c = olGetCart(); if (!c[key]) return; c[key].qty = Math.min(50, c[key].qty + delta); if (c[key].qty <= 0) delete c[key]; olSaveCart(c); }
function olRemove(key){ var c = olGetCart(); delete c[key]; olSaveCart(c); }
function olOpenCart(){ document.getElementById('olCartPanel').classList.add('open'); document.getElementById('olCartBackdrop').classList.add('show'); document.body.style.overflow = 'hidden'; }
function olCloseCart(){ document.getElementById('olCartPanel').classList.remove('open'); document.getElementById('olCartBackdrop').classList.remove('show'); document.body.style.overflow = ''; }
function olRender(){
  var c = olGetCart(), count = 0, total = 0;
  for (var k in c){ count += c[k].qty; total += c[k].qty * c[k].price; }
  var fab = document.getElementById('olCartFab'); if (!fab) return;
  document.getElementById('olCartCount').textContent = count;
  fab.classList.toggle('has-items', count > 0);
  document.getElementById('olCartTotal').textContent = olEur(total);
  document.querySelectorAll('.ol-qty').forEach(function(q){ var k = q.dataset.key; q.querySelector('.ol-num').textContent = c[k] ? c[k].qty : 0; });
  var body = document.getElementById('olCartBody'), btn = document.getElementById('olCheckoutBtn');
  if (count === 0){ body.innerHTML = '<p class="ol-empty">' + olEsc(OL_T.empty) + '</p>'; btn.classList.add('disabled'); return; }
  btn.classList.remove('disabled');
  var html = '';
  for (var k in c){ var it = c[k], ke = olEsc(k);
    html += '<div class="ol-cart-item"><div class="ol-ci-main"><div class="ol-ci-name">' + olEsc(it.name) + '</div>' +
      '<div class="ol-ci-cat">' + olEsc(it.cat) + (it.sub ? ' · ' + olEsc(it.sub) : '') + '</div>' +
      '<div class="ol-ci-price">' + olEur(it.price) + ' × ' + it.qty + ' = <strong>' + olEur(it.price * it.qty) + '</strong></div></div>' +
      '<div class="ol-ci-qty"><button type="button" data-k="' + ke + '" data-d="-1" aria-label="−">−</button><span>' + it.qty + '</span>' +
      '<button type="button" data-k="' + ke + '" data-d="1" aria-label="+">+</button>' +
      '<button type="button" class="ol-ci-rm" data-k="' + ke + '" data-rm="1">' + olEsc(OL_T.remove) + '</button></div></div>';
  }
  body.innerHTML = html;
  body.querySelectorAll('button[data-k]').forEach(function(b){
    b.addEventListener('click', function(){ if (b.dataset.rm) olRemove(b.dataset.k); else olChange(b.dataset.k, parseInt(b.dataset.d, 10)); });
  });
}
