'use strict';
// Manas komplektācijas: kopēt kopīgošanas saiti, dublēt, dzēst.
(function () {
  const data = document.getElementById('app-data');
  if (!data) return;

  async function call(payload) {
    const res = await fetch(data.dataset.api, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': data.dataset.csrf },
      body: JSON.stringify(payload),
    });
    let body = {};
    try { body = await res.json(); } catch (_) { /* nav JSON */ }
    if (!res.ok) throw new Error(body.error || 'Kļūda');
    return body;
  }

  document.addEventListener('click', async (e) => {
    const share = e.target.closest('[data-share]');
    const dup = e.target.closest('[data-dup]');
    const del = e.target.closest('[data-del]');
    try {
      if (share) {
        const d = await call({ action: 'share', build_id: Number(share.dataset.share) });
        try { await navigator.clipboard.writeText(d.url); alert('Saite nokopēta:\n' + d.url); }
        catch (_) { window.prompt('Kopīgošanas saite:', d.url); }
      } else if (dup) {
        await call({ action: 'duplicate', build_id: Number(dup.dataset.dup) });
        window.location.reload();
      } else if (del) {
        if (!window.confirm('Dzēst šo komplektāciju? To nevarēs atcelt.')) return;
        await call({ action: 'delete', build_id: Number(del.dataset.del) });
        window.location.reload();
      }
    } catch (err) {
      alert(err.message || 'Kļūda');
    }
  });
})();
