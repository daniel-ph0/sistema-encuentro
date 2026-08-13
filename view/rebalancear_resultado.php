<?php // view/rebalancear_resultado.php ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Redimensionado aplicado</title>
  <link rel="stylesheet" href="/assets/css/estilos.css">
  <style>
    table { border-collapse: collapse; }
    td, th { border:1px solid #999; padding:6px 10px; }
  </style>
</head>
<body>
  <h1>Redimensionado aplicado</h1>
  <p>Actualizados correctamente: <b id="ok">0</b></p>
  <p>Sin cambios/errores: <b id="err">0</b></p>

  <h2>Resumen por género y equipo</h2>

  <h3>Hombre</h3>
  <table id="th"></table>

  <h3>Mujer</h3>
  <table id="tm"></table>

  <p style="margin-top:16px"><a href="/view/ver_registros.php">Volver a registros</a></p>

  <script>
    const data = sessionStorage.getItem('rebalanceoResultado');
    if (!data) {
      // Si se entra directo, regresa al listado
      window.location.href = '/view/ver_registros.php';
    } else {
      const res = JSON.parse(data);
      document.getElementById('ok').textContent  = res.aplicados || 0;
      document.getElementById('err').textContent = res.fallidos  || 0;

      const orderH = ['Equipo Azul','Equipo Verde','Equipo Rojo'];
      const orderM = ['Equipo Blanco','Equipo Rosa','Equipo Amarillo'];

      const paint = (tblId, order, map) => {
        const tbl = document.getElementById(tblId);
        tbl.innerHTML = `
          <thead><tr><th>Equipo</th><th>Conteo</th></tr></thead>
          <tbody>
            ${order.map(eq=>`<tr><td>${eq}</td><td>${map[eq] ?? 0}</td></tr>`).join('')}
          </tbody>`;
      };

      paint('th', orderH, res.resumen?.hombre || {});
      paint('tm', orderM, res.resumen?.mujer  || {});

      // Evita que el resultado quede viejo si se regresa
      sessionStorage.removeItem('rebalanceoResultado');
    }
  </script>
</body>
</html>
