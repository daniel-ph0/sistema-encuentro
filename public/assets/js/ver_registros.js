// public/assets/js/ver_registros.js
(function () {
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  // Botones de la barra
  $('#btnRegistro')?.addEventListener('click', () => {
    window.location.href = '/view/registro.php';
  });

  $('#btnRefresh')?.addEventListener('click', () => {
    window.location.reload();
  });

  $('#btnPreview')?.addEventListener('click', () => {
    window.location.href = '/view/rebalancear_preview.php';
  });

  // Confirmación de borrado compatible con phpdesktop (usa dialogs.js si existe)
  function attachDeleteHandlers(scope = document) {
    $$('.btn-delete', scope).forEach(a => {
      a.addEventListener('click', async (e) => {
        e.preventDefault();
        const id = a.dataset.id || '';
        const msg = `¿Eliminar registro #${id}?`;

        try {
          const ok = window.confirm2
            ? await window.confirm2(msg)
            : window.confirm(msg);
          if (ok) window.location.href = a.href;
        } catch {
          if (window.confirm(msg)) window.location.href = a.href;
        }
      }, { once: true });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    attachDeleteHandlers(document);
  });
})();

// /public/assets/js/ver_registros.js (v2) – Confirmación de eliminar compatible con phpdesktop
(function () {
  // Delegación por si la tabla se regenerara alguna vez
  document.addEventListener('click', async (ev) => {
    const a = ev.target.closest('a.btn-delete');
    if (!a) return;

    ev.preventDefault();

    const href = a.getAttribute('data-href') || a.href;
    const id   = a.getAttribute('data-id') || '?';

    // Usa confirm2 (polyfill) si está disponible; si no, confirm nativo.
    let ok;
    if (window.confirm2) {
      ok = await window.confirm2(`¿Eliminar registro #${id}?`);
    } else {
      ok = confirm(`¿Eliminar registro #${id}?`);
    }

    if (ok) window.location.href = href;
  });
})();

// assets/js/ver_registros.js
document.addEventListener('DOMContentLoaded', () => {
  // ---------- Seleccionar / deseleccionar todos ----------
  const checkAll = document.getElementById('checkAll');
  if (checkAll) {
    checkAll.addEventListener('change', () => {
      const checked = checkAll.checked;
      document.querySelectorAll('.row-select').forEach(ch => {
        ch.checked = checked;
      });
    });
  }

  // ---------- Modal eliminar miembro ----------
  const modalEl   = document.getElementById('modalEliminarMiembro');
  if (!modalEl) return;

  const modal     = bootstrap.Modal.getOrCreateInstance(modalEl);
  const textoNom  = document.getElementById('textoEliminarMiembro');
  const textoId   = document.getElementById('textoEliminarMiembroId');
  const help      = document.getElementById('miembroDeleteHelp');
  const btnConf   = document.getElementById('btnConfirmarEliminarMiembro');

  let hrefEliminar = null;

  function setErrorDelete(msg) {
    if (!help) return;
    help.textContent = msg || '';
    help.classList.toggle('d-none', !msg);
  }

  // Abrir modal al hacer clic en el botón eliminar
  document.querySelectorAll('.btn-delete-miembro').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();

      const id     = btn.dataset.id || '';
      const nombre = btn.dataset.nombre || '';
      hrefEliminar = btn.dataset.href || btn.getAttribute('href');

      if (textoNom) textoNom.textContent = nombre;
      if (textoId)  textoId.textContent  = id;
      setErrorDelete('');
      modal.show();
    });
  });

  // Confirmar eliminación
  if (btnConf) {
    btnConf.addEventListener('click', () => {
      setErrorDelete('');
      if (!hrefEliminar) {
        setErrorDelete('No se encontró la URL de eliminación.');
        return;
      }
      // Redirigimos al controlador
      window.location.href = hrefEliminar;
    });
  }
});

