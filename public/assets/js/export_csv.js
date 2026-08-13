// assets/js/export_csv.js
document.addEventListener('DOMContentLoaded', () => {
  const btnExport = document.getElementById('btnExport');
  const checkAll  = document.getElementById('checkAll');

  const rowChecks = () => Array.from(document.querySelectorAll('.row-select'));
  const colChecks = () => Array.from(document.querySelectorAll('.csv-col'));

  function rebuildHref() {
    if (!btnExport) return;
    const base = btnExport.getAttribute('data-base') || btnExport.href;
    const url  = new URL(base, location.origin);

    // Cols seleccionadas -> &cols=a,b,c
    const cols = colChecks()
      .filter(c => c.checked)
      .map(c => (c.dataset.col || '').trim())
      .filter(Boolean);

    if (cols.length) {
      url.searchParams.set('cols', cols.join(','));
    } else {
      url.searchParams.delete('cols'); // deja default / validación backend
    }

    // IDs seleccionados -> &ids=1,5,9
    const ids = rowChecks()
      .filter(c => c.checked)
      .map(c => c.value.trim())
      .filter(Boolean);

    if (ids.length) {
      url.searchParams.set('ids', ids.join(','));
    } else {
      url.searchParams.delete('ids'); // exportará por filtros
    }

    btnExport.href = url.pathname + '?' + url.searchParams.toString();
  }

  // Seleccionar todo
  if (checkAll) {
    checkAll.addEventListener('change', () => {
      rowChecks().forEach(cb => { cb.checked = checkAll.checked; });
      rebuildHref();
    });
  }

  // Cambios por fila/columnas
  document.addEventListener('change', (e) => {
    const el = e.target;
    if (!el) return;

    if (el.classList.contains('row-select')) {
      // sync maestro
      if (checkAll) {
        const all = rowChecks();
        const marked = all.filter(x => x.checked).length;
        checkAll.indeterminate = marked > 0 && marked < all.length;
        checkAll.checked = marked === all.length;
      }
      rebuildHref();
    } else if (el.classList.contains('csv-col')) {
      rebuildHref();
    }
  });

  // “Todos / Ninguno” del picker
  const btnAll  = document.getElementById('csv-all');
  const btnNone = document.getElementById('csv-none');
  if (btnAll)  btnAll.addEventListener('click', () => { colChecks().forEach(c => c.checked = true);  rebuildHref(); });
  if (btnNone) btnNone.addEventListener('click', () => { colChecks().forEach(c => c.checked = false); rebuildHref(); });

  rebuildHref();
});
