'use strict';
// Profila "Izskats": krāsu izvēle ar tūlītēju priekšskatījumu. Krāsu matemātika ir serverī (api/theme.php),
// šeit tikai pieprasījums un CSS ievietošana lapā.
(function () {
  const form = document.getElementById('theme-form');
  if (!form) return;
  const msg = document.getElementById('theme-msg');
  const inputs = { bg: form.elements.bg, text: form.elements.text, accent: form.elements.accent };
  let style = document.getElementById('theme-preview');
  if (!style) {
    style = document.createElement('style');
    style.id = 'theme-preview';
    document.head.appendChild(style);   // pēdējais <style>, lai pārraksta saglabāto tēmu
  }
  let timer;
  let seq = 0;

  function readouts() {
    Object.entries(inputs).forEach(([k, el]) => {
      const out = form.querySelector('[data-readout="' + k + '"]');
      if (out) out.textContent = el.value;
    });
  }

  async function preview() {
    const mine = ++seq;
    const q = new URLSearchParams({ bg: inputs.bg.value, text: inputs.text.value, accent: inputs.accent.value });
    try {
      const res = await fetch(form.dataset.api + '?' + q.toString());
      const d = await res.json();
      if (mine !== seq) return;                // atbilde novecojusi, jau ir jaunāka izvēle
      if (d.errors && d.errors.length) {
        msg.textContent = d.errors.join(' ');
        msg.hidden = false;
        return;
      }
      msg.hidden = true;
      style.textContent = d.css;
    } catch (_) { /* priekšskatījums nav obligāts */ }
  }

  Object.values(inputs).forEach((el) => el.addEventListener('input', () => {
    readouts();
    clearTimeout(timer);
    timer = setTimeout(preview, 120);
  }));

  document.querySelectorAll('[data-preset]').forEach((btn) => btn.addEventListener('click', () => {
    const p = JSON.parse(btn.dataset.preset);
    inputs.bg.value = p.bg; inputs.text.value = p.text; inputs.accent.value = p.accent;
    readouts();
    preview();
  }));
})();
