/* Progressive enhancement only; every field remains usable without JS. */
(() => {
  'use strict';
  const kind = document.getElementById('inv-kind');
  const mode = document.getElementById('inv-mode');
  const group = document.getElementById('package-components');
  const addButton = document.getElementById('add-inventory-component');
  if (!kind || !mode || !group || !addButton) return;
  const rows = Array.from(group.querySelectorAll('.manage-comp-row'));
  function sync() {
    if (kind.value === 'item' && !mode.disabled) mode.value = 'direct';
    group.hidden = !(kind.value === 'package' && mode.value === 'components');
  }
  const revealed = new Set();
  rows.forEach((row, index) => {
    if (index < 4 || row.dataset.selected === '1') revealed.add(index);
  });
  function showRows() {
    rows.forEach((row, i) => { row.hidden = !revealed.has(i); });
    const full = revealed.size >= rows.length;
    addButton.hidden = full;
    addButton.disabled = full;
  }
  addButton.addEventListener('click', () => {
    const i = rows.findIndex((row, index) => !revealed.has(index));
    if (i < 0) return;
    revealed.add(i); showRows();
    rows[i].querySelector('select')?.focus();
  });
  kind.addEventListener('change', sync);
  mode.addEventListener('change', sync);
  showRows(); sync();
})();
