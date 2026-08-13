// /public/assets/js/rebalanceo_preview.js
(() => {
  let plan = null;

  const $status  = document.getElementById('status');
  const $btnPrev = document.getElementById('btnPreview');
  const $btnApply= document.getElementById('btnApply');

  const $tblHBody = document.querySelector('#tblH tbody');
  const $tblMBody = document.querySelector('#tblM tbody');
  const $movH = document.getElementById('movH');
  const $movM = document.getElementById('movM');
  const $tblMovsBody = document.querySelector('#tblMovs tbody');

  const orderH = ['Equipo Azul','Equipo Verde','Equipo Rojo'];
  const orderM = ['Equipo Blanco','Equipo Rosa','Equipo Amarillo'];

  function setStatus(msg, cls='muted'){ $status.className = cls; $status.textContent = msg; }

  function fillTeamTable(tbody, order, ini, target, fin){
    tbody.innerHTML = order.map(eq => `
      <tr>
        <td>${eq}</td>
        <td>${ini?.[eq] ?? 0}</td>
        <td>${target?.[eq] ?? 0}</td>
        <td>${fin?.[eq] ?? 0}</td>
      </tr>
    `).join('');
  }

  function renderMovTable(movs){
    if (!$tblMovsBody) return;
    if (!movs.length) {
      $tblMovsBody.innerHTML = `<tr><td colspan="7" class="muted">No hay movimientos.</td></tr>`;
      return;
    }
    $tblMovsBody.innerHTML = movs.map(m => `
      <tr>
        <td>${m.id}</td>
        <td>${m.nombre}</td>
        <td>${m.edad}</td>
        <td>${m.genero ?? ''}</td>
        <td>${m.equipo_origen}</td>
        <td style="text-align:center">→</td>
        <td>${m.equipo_destino}</td>
      </tr>
    `).join('');
  }

  $btnPrev.onclick = async () => {
    setStatus('Generando plan...', 'muted');
    $btnApply.disabled = true;

    try {
      const res = await fetch('/controller/RebalanceoController.php?action=preview');
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (data.status !== 'ok') throw new Error(data.message || 'Error');

      plan = data;

      const H = data.planes.hombre;
      const M = data.planes.mujer;

      fillTeamTable($tblHBody, orderH, H.conteo_inicial, H.objetivos, H.conteo_final);
      fillTeamTable($tblMBody, orderM, M.conteo_inicial, M.objetivos, M.conteo_final);

      $movH.textContent = H.movimientos.length;
      $movM.textContent = M.movimientos.length;

      renderMovTable([...(H.movimientos||[]), ...(M.movimientos||[])]);

      const total = (H.movimientos?.length||0) + (M.movimientos?.length||0);
      setStatus(`Plan listo: ${total} movimiento(s) propuestos.`, total ? 'ok' : 'warn');
      $btnApply.disabled = total === 0;

    } catch (e) {
      setStatus('Error generando plan: ' + e.message, 'err');
      console.error(e);
    }
  };

  $btnApply.onclick = async () => {
    if (!plan) return;

    const movimientos = [
      ...(plan.planes?.hombre?.movimientos || []),
      ...(plan.planes?.mujer?.movimientos  || [])
    ];
    if (!movimientos.length) return;

    const msg = '¿Aplicar la redimensión de equipos?\nSe actualizarán los equipos mostrados en la tabla.';
    const ok = window.confirm2 ? await window.confirm2(msg) : window.confirm(msg);
    if (!ok) return;

    try {
      setStatus('Aplicando cambios...', 'muted');
      $btnApply.disabled = true;

      const res = await fetch('/controller/RebalanceoController.php?action=apply', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ movimientos })
      });
      const out = await res.json();
      if (out.status !== 'ok') throw new Error(out.message || 'Error al aplicar');

      sessionStorage.setItem('rebalanceoResultado', JSON.stringify(out));
      window.location.href = '/view/rebalancear_resultado.php';

    } catch (e) {
      setStatus('Error al aplicar: ' + e.message, 'err');
      $btnApply.disabled = false;
      console.error(e);
    }
  };
})();
