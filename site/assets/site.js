/* site.js — photo lightbox for any [data-lightbox] container of <button class="photo" data-src="…">. */
(function () {
  var groups = document.querySelectorAll('[data-lightbox]');
  if (!groups.length) return;
  var svg = function (d) { return '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; };
  var lb = document.createElement('div');
  lb.className = 'lb'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.hidden = true;
  lb.innerHTML = '<button type="button" class="lb-btn lb-close" aria-label="Close">' + svg('<path d="M6 6l12 12M18 6 6 18"/>') + '</button>' +
    '<button type="button" class="lb-btn lb-prev" aria-label="Previous">' + svg('<path d="m15 5-7 7 7 7"/>') + '</button>' +
    '<figure class="lb-stage"><img alt=""><figcaption class="lb-count"></figcaption></figure>' +
    '<button type="button" class="lb-btn lb-next" aria-label="Next">' + svg('<path d="m9 5 7 7-7 7"/>') + '</button>';
  document.body.appendChild(lb);
  var img = lb.querySelector('img'), count = lb.querySelector('.lb-count'), list = [], idx = 0, last = null, sx = 0;
  function show() { img.src = list[idx]; count.textContent = (idx + 1) + ' / ' + list.length; }
  function open(srcs, i, from) { list = srcs; idx = i; last = from; show(); lb.hidden = false; document.body.style.overflow = 'hidden'; lb.querySelector('.lb-close').focus(); }
  function close() { lb.hidden = true; document.body.style.overflow = ''; if (last) last.focus(); }
  function step(d) { idx = (idx + d + list.length) % list.length; show(); }
  groups.forEach(function (g) {
    var btns = [].slice.call(g.querySelectorAll('[data-src]')), srcs = btns.map(function (b) { return b.getAttribute('data-src'); });
    btns.forEach(function (b, i) { b.addEventListener('click', function () { open(srcs, i, b); }); });
  });
  lb.querySelector('.lb-close').addEventListener('click', close);
  lb.querySelector('.lb-prev').addEventListener('click', function () { step(-1); });
  lb.querySelector('.lb-next').addEventListener('click', function () { step(1); });
  lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb-stage')) close(); });
  document.addEventListener('keydown', function (e) {
    if (lb.hidden) return;
    if (e.key === 'Escape') close(); else if (e.key === 'ArrowRight') step(1); else if (e.key === 'ArrowLeft') step(-1);
  });
  lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function (e) { var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1); }, { passive: true });
})();
