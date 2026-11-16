'use strict';
// Katalogs: "Pievienot" sūta pieprasījumu uz api/build.php; "Salīdzināt" rāda pogu, kad atzīmētas ≥ 2 detaļas.
(function () {
  const data = document.getElementById('app-data');
  if (!data) return;

  document.querySelectorAll('[data-add]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try {
        const res = await fetch(data.dataset.api, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': data.dataset.csrf },
          body: JSON.stringify({ action: 'add', component_id: Number(btn.dataset.add) }),
        });
        if (!res.ok) throw new Error((await res.json()).error || 'Kļūda');
        window.location.reload();
      } catch (err) {
        btn.disabled = false;
        alert(err.message || 'Neizdevās pievienot detaļu.');
      }
    });
  });

  const cmpBtn = document.getElementById('compare-btn');
  const boxes = document.querySelectorAll('input[name="ids[]"]');
  function updateCompare() {
    const n = [...boxes].filter((b) => b.checked).length;
    if (cmpBtn) { cmpBtn.hidden = n < 2; cmpBtn.querySelector('span').textContent = String(n); }
  }
  boxes.forEach((b) => b.addEventListener('change', () => {
    if ([...boxes].filter((x) => x.checked).length > 3) b.checked = false;
    updateCompare();
  }));
  updateCompare();
})();
