// /public/assets/js/dialogs.js
(() => {
  function ensureWrap() {
    let wrap = document.getElementById('dlg-wrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'dlg-wrap';
      wrap.style.cssText =
        'position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.4);z-index:2147483647;';
      document.body.appendChild(wrap);
    }
    return wrap;
  }

  function openDialog({ message, buttons }) {
    return new Promise((resolve) => {
      const wrap = ensureWrap();
      wrap.innerHTML = `
        <div id="dlg" style="min-width:280px;max-width:90vw;background:#fff;border:1px solid #ccc;border-radius:6px;box-shadow:0 10px 40px rgba(0,0,0,.25);padding:16px;font:14px system-ui,Segoe UI,Roboto,Arial;">
          <div id="dlg-msg" style="white-space:pre-wrap;margin-bottom:14px"></div>
          <div id="dlg-actions" style="display:flex;gap:8px;justify-content:flex-end"></div>
        </div>`;
      const msg = wrap.querySelector('#dlg-msg');
      const actions = wrap.querySelector('#dlg-actions');
      msg.textContent = String(message);

      const close = (val) => {
        wrap.style.display = 'none';
        document.removeEventListener('keydown', onKey);
        resolve(val);
      };
      const onKey = (e) => {
        if (e.key === 'Escape') close(false);
        if (e.key === 'Enter') close(true);
      };
      document.addEventListener('keydown', onKey);

      buttons.forEach((cfg) => {
        const b = document.createElement('button');
        b.textContent = cfg.label;
        if (cfg.primary) b.autofocus = true;
        b.addEventListener('click', () => close(cfg.value));
        actions.appendChild(b);
      });

      wrap.style.display = 'flex';
      (actions.querySelector('button[autofocus]') || actions.querySelector('button'))?.focus();
    });
  }

  // APIs públicas
  window.confirm2 = function (message, { ok = 'Aceptar', cancel = 'Cancelar' } = {}) {
    return openDialog({
      message,
      buttons: [
        { label: cancel, value: false },
        { label: ok, value: true, primary: true },
      ],
    });
  };

  window.alert2 = function (message, { ok = 'Aceptar' } = {}) {
    return openDialog({
      message,
      buttons: [{ label: ok, value: true, primary: true }],
    }).then(() => {});
  };
})();
