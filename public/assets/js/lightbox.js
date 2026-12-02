'use strict';
// Bilžu palielināšana: dubultklikšķis uz jebkuras bildes ar data-full atver pilnekrāna skatu.
// Skatā: bultiņas / pogas = nākamā un iepriekšējā bilde, dubultklikšķis uz bildes = tuvināt (ritināt, lai redzētu sīkumus),
// Esc vai klikšķis uz fona = aizvērt. Detaļas lapā sīktēli (data-thumb) nomaina galveno bildi.

function wrapIndex(i, n) {
  return n <= 0 ? 0 : ((i % n) + n) % n;
}

/** Nolasa data-gallery (JSON saraksts); ja nav derīgs vai nesatur pašreizējo bildi, rāda tikai to. */
function parseGallery(json, full) {
  let list = [];
  try { list = JSON.parse(json || '[]'); } catch (_) { list = []; }
  list = Array.isArray(list) ? list.filter((x) => typeof x === 'string') : [];
  const index = list.indexOf(full);
  return index < 0 ? { list: [full], index: 0 } : { list, index };
}

/** Cik platu padarīt bildi tuvinājumā: vismaz reālais izmērs un vismaz 1,5 reizes platāks par skatu. */
function zoomTarget(naturalWidth, stageWidth) {
  return Math.max(naturalWidth || 0, stageWidth * 1.5);
}

if (typeof document !== 'undefined' && !window.__pcppLightbox) {
  window.__pcppLightbox = true;   // aizsardzība pret dubultu ielādi (citādi bultiņas "izlaistu" bildes)
  (function () {
    let box = null, stage, img, counter, prevBtn, nextBtn;
    let items = [], idx = 0, lastFocus = null;

    function build() {
      box = document.createElement('div');
      box.className = 'lb';
      box.hidden = true;
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');
      box.setAttribute('aria-label', 'Palielināta bilde');
      box.innerHTML =
        '<div class="lb-bar"><span class="lb-count"></span>' +
        '<span class="lb-hint">Dubultklikšķis uz bildes: tuvināt / tālināt · Esc: aizvērt</span>' +
        '<button type="button" class="lb-btn lb-close" aria-label="Aizvērt">✕</button></div>' +
        '<div class="lb-stage"><img class="lb-img" alt=""></div>' +
        '<button type="button" class="lb-btn lb-nav lb-prev" aria-label="Iepriekšējā bilde">‹</button>' +
        '<button type="button" class="lb-btn lb-nav lb-next" aria-label="Nākamā bilde">›</button>';
      document.body.appendChild(box);
      stage = box.querySelector('.lb-stage');
      img = box.querySelector('.lb-img');
      counter = box.querySelector('.lb-count');
      prevBtn = box.querySelector('.lb-prev');
      nextBtn = box.querySelector('.lb-next');

      box.querySelector('.lb-close').addEventListener('click', close);
      prevBtn.addEventListener('click', () => go(-1));
      nextBtn.addEventListener('click', () => go(1));
      box.addEventListener('click', (e) => { if (e.target === box || e.target === stage) close(); });
      img.addEventListener('dblclick', toggleZoom);
    }

    function show() {
      img.classList.remove('zoomed');
      img.style.width = '';
      img.src = items[idx];
      counter.textContent = (idx + 1) + ' / ' + items.length;
      prevBtn.hidden = nextBtn.hidden = items.length < 2;
      stage.scrollTo(0, 0);
      if (items.length > 1) { new Image().src = items[wrapIndex(idx + 1, items.length)]; }
    }

    function go(step) { idx = wrapIndex(idx + step, items.length); show(); }

    function toggleZoom(ev) {
      if (img.classList.contains('zoomed')) {
        img.classList.remove('zoomed');
        img.style.width = '';
        return;
      }
      const r = img.getBoundingClientRect();
      const relX = (ev.clientX - r.left) / r.width;
      const relY = (ev.clientY - r.top) / r.height;
      img.classList.add('zoomed');
      img.style.width = zoomTarget(img.naturalWidth, stage.clientWidth) + 'px';
      stage.scrollLeft = relX * img.offsetWidth - stage.clientWidth / 2;
      stage.scrollTop = relY * img.offsetHeight - stage.clientHeight / 2;
    }

    function open(list, index) {
      if (!box) build();
      items = list;
      idx = index;
      lastFocus = document.activeElement;
      show();
      box.hidden = false;
      document.body.classList.add('lb-open');
      box.querySelector('.lb-close').focus();
    }

    function close() {
      if (!box || box.hidden) return;
      box.hidden = true;
      document.body.classList.remove('lb-open');
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function openFrom(el) {
      const g = parseGallery(el.dataset.gallery, el.dataset.full);
      open(g.list, g.index);
    }

    document.addEventListener('dblclick', (e) => {
      const t = e.target.closest ? e.target.closest('img[data-full]') : null;
      if (!t || (box && box.contains(t))) return;
      e.preventDefault();
      openFrom(t);
    });

    document.addEventListener('click', (e) => {
      const thumb = e.target.closest ? e.target.closest('[data-thumb]') : null;
      if (thumb) {
        const root = thumb.closest('.gallery');
        const main = root && root.querySelector('img[data-full]');
        if (main) {
          main.src = thumb.dataset.thumb;
          main.dataset.full = thumb.dataset.thumb;
          root.querySelectorAll('.thumb').forEach((x) => x.classList.toggle('is-active', x === thumb));
        }
        return;
      }
      const btn = e.target.closest ? e.target.closest('[data-zoom-open]') : null;
      if (btn) {
        const main = btn.closest('.gallery').querySelector('img[data-full]');
        if (main) openFrom(main);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (!box || box.hidden) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') go(-1);
      else if (e.key === 'ArrowRight') go(1);
    });
  })();
}

if (typeof module !== 'undefined' && module.exports) module.exports = { wrapIndex, parseGallery, zoomTarget };
