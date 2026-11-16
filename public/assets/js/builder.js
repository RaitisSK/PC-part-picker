'use strict';
// Komplektācijas veidotājs: sūta darbības uz api/build.php un nomaina paneļa HTML.
// Visa saderības loģika ir serverī (CompatibilityEngine); šeit tikai attēlošana.
(function () {
  const root = document.getElementById('build-root');
  if (!root) return;
  const api = root.dataset.api, csrf = root.dataset.csrf;
  const panel = document.getElementById('build-panel');
  const toast = document.getElementById('toast');
  let toastTimer;

  function say(message, kind) {
    toast.className = 'alert toast ' + (kind === 'err' ? 'alert-err' : kind === 'ok' ? 'alert-ok' : 'alert-info');
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 4000);
  }

  async function call(payload) {
    const res = await fetch(api, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(payload),
    });
    let data = {};
    try { data = await res.json(); } catch (_) { /* nav JSON */ }
    if (!res.ok) throw new Error(data.error || 'Kļūda');
    return data;
  }
  function show(data) { if (data.html !== undefined) panel.innerHTML = data.html; return data; }
  const fail = (err) => say(err.message || 'Kļūda', 'err');

  root.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-remove-slot]');
    if (rm) { call({ action: 'remove', slot: rm.dataset.removeSlot }).then(show).catch(fail); return; }

    const tabBtn = e.target.closest('[data-tab-open]');
    if (tabBtn) {
      e.preventDefault();
      const name = tabBtn.dataset.tabOpen;
      panel.querySelectorAll('[data-tab]').forEach((p) => { p.hidden = p.dataset.tab !== name; });
      panel.querySelectorAll('.tab').forEach((t) => t.classList.toggle('is-active', t.dataset.tabOpen === name));
      return;
    }

    const act = e.target.closest('[data-action]');
    if (!act) return;
    if (act.dataset.action === 'save') {
      call({ action: 'save' }).then(show).then((d) => say(d.message || 'Saglabāts.', 'ok')).catch(fail);
    } else if (act.dataset.action === 'share') {
      call({ action: 'share' }).then(async (d) => {
        try { await navigator.clipboard.writeText(d.url); say('Saite nokopēta: ' + d.url, 'ok'); }
        catch (_) { window.prompt('Kopīgošanas saite:', d.url); }
      }).catch(fail);
    }
  });

  root.addEventListener('change', (e) => {
    const f = e.target.closest('[data-meta]');
    if (f) call({ action: 'meta', [f.dataset.meta]: f.value }).then(show).catch(fail);
  });
})();
