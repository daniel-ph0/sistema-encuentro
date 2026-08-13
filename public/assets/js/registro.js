(function(){
  const $g = document.getElementById('genero');
  const $e = document.getElementById('edad');
  const $p = document.getElementById('equipo_preview');

  function calcEquipo(g, edad){
    g = (g || '').toLowerCase();
    edad = parseInt(edad || 0, 10);
    if (g === 'hombre') {
      if (edad >= 11 && edad <= 20) return 'Equipo Azul';
      if (edad >= 21 && edad <= 30) return 'Equipo Verde';
      if (edad >= 31 && edad <= 100) return 'Equipo Rojo';
    } else if (g === 'mujer') {
      if (edad >= 11 && edad <= 20) return 'Equipo Blanco';
      if (edad >= 21 && edad <= 30) return 'Equipo Rosa';
      if (edad >= 31 && edad <= 100) return 'Equipo Amarillo';
    }
    return '';
  }

  function updatePreview(){
    if (!$p) return;
    const nuevo = calcEquipo($g?.value, $e?.value);
    if (nuevo) $p.value = nuevo;   // solo cambia si hay cálculo válido
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', updatePreview);
  } else {
    updatePreview();
  }
  $g?.addEventListener('change', updatePreview);
  $e?.addEventListener('input', updatePreview);
})();
