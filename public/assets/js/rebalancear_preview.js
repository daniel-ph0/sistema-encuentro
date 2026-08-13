// public/assets/js/rebalancear_preview.js
(function () {
  let planGlobal = null;

  const $status = document.getElementById('status');
  const $btnPreview = document.getElementById('btnPreview');
  const $btnApply = document.getElementById('btnApply');
  const $resumen = document.getElementById('resumen');
  const $contenedor = document.getElementById('contenedor-tablas');
  const $debug = document.getElementById('debug');

  const setStatus = (msg, cls='muted') => {
    if (!$status) return;
    $status.className = cls;
    $status.textContent = msg;
  };

  const distChips = (obj) =>
    Object.entries(obj || {}).map(([k,v]) =>
      `<span class="chipx">${k}: <b>${v}</b></span>`).join(' ');

  function pintarResumen(data){
    const rH = data?.resumen?.hombre || { movimientos:0, distribucion_final:{} };
    const rM = data?.resumen?.mujer  || { movimientos:0, distribucion_final:{} };
    $resumen.innerHTML = `
      <div class="card" style="margin-top:8px">
        <h3>Resumen</h3>
        <p><b>Hombres</b>: movimientos propuestos: <b>${rH.movimientos}</b></p>
        <p>Distribución final: ${distChips(rH.distribucion_final)}</p>
        <p><b>Mujeres</b>: movimientos propuestos: <b>${rM.movimientos}</b></p>
        <p>Distribución final: ${distChips(rM.distribucion_final)}</p>
      </div>`;
  }

  function tablaMovs(titulo, lista){
    if (!lista || !lista.length) {
      return `<div class="card"><h3>${titulo}</h3><p class="muted">Sin movimientos.</p></div>`;
    }
    const rows = lista.map(m => `
      <tr>
        <td>${m.id}</td><td>${m.nombre}</td><td>${m.edad}</td>
        <td>${m.equipo_origen}</td><td>${m.equipo_destino}</td>
      </tr>`).join('');
    return `
      <div class="card" style="margin-top:12px">
        <h3>${titulo}</h3>
        <table>
          <thead><tr><th>ID</th><th>Nombre</th><th>Edad</th><th>Origen</th><th>Destino</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>`;
  }

  function pintarTablas(data){
    const h = data?.planes?.hombre?.movimientos || [];
    const m = data?.planes?.mujer?.movimientos  || [];
    $contenedor.innerHTML = tablaMovs('Movimientos propuestos (Hombres)', h)
                          + tablaMovs('Movimientos propuestos (Mujeres)', m);
  }

  $btnPreview?.addEventListener('click', async () => {
    setStatus('Generando plan...', 'muted');
    $btnApply.disabled = true;
    $resumen.innerHTML = '';
    $contenedor.innerHTML = '';
    $debug.style.display = 'none';

    try {
      const resp = await fetch('/controller/RebalanceoController.php?action=preview');
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const data = await resp.json();
      planGlobal = data;
      pintarResumen(data);
      pintarTablas(data);
      const totalMovs = (data?.planes?.hombre?.movimientos?.length || 0)
                      + (data?.planes?.mujer?.movimientos?.length || 0);
      setStatus(`Plan listo: ${totalMovs} movimiento(s) propuestos.`, totalMovs ? 'ok' : 'warn');
      $btnApply.disabled = totalMovs === 0;
      $debug.textContent = JSON.stringify(data, null, 2);
    } catch (e) {
      setStatus('Error generando plan: ' + e.message, 'err');
    }
  });

  $btnApply?.addEventListener('click', async () => {
    if (!planGlobal) { alert('Primero genera el plan'); return; }
    const movimientos = [
      ...(planGlobal?.planes?.hombre?.movimientos || []),
      ...(planGlobal?.planes?.mujer?.movimientos  || [])
    ];
    if (!movimientos.length) { alert('No hay movimientos'); return; }
    if (!confirm('¿Aplicar ' + movimientos.length + ' movimientos a la base de datos?')) return;

    setStatus('Aplicando cambios...', 'muted');
    $btnApply.disabled = true;

    try {
      const resp = await fetch('/controller/RebalanceoController.php?action=apply', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ movimientos })
      });
      const data = await resp.json();
      if (data.status === 'ok') {
        setStatus('Rebalanceo aplicado: ' + data.aplicados + ' cambio(s).', 'ok');
      } else {
        throw new Error(data.message || 'Error desconocido');
      }
    } catch (e) {
      setStatus('Error al aplicar: ' + e.message, 'err');
      $btnApply.disabled = false;
    }
  });
})();
