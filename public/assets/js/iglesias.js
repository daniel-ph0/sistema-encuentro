// assets/js/iglesias.js
document.addEventListener('DOMContentLoaded', () => {
  const inputNombre = document.getElementById('nuevaIglesiaNombre');
  const btnGuardar  = document.getElementById('btnGuardarIglesia');

  // mensaje debajo del select
  const helpForm    = document.getElementById('iglesiaHelp');
  // mensaje dentro del modal agregar/editar
  const helpModal   = document.getElementById('iglesiaHelpModal');

  const selectIgl   = document.getElementById('iglesia');

  const btnAgregar  = document.getElementById('btnAbrirModalIglesia');
  const btnEditar   = document.getElementById('btnEditarIglesia');
  const btnEliminar = document.getElementById('btnEliminarIglesia');

  const modalEl     = document.getElementById('modalIglesia');
  const modalTitulo = document.getElementById('modalIglesiaTitulo');
  const modal       = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;

  if (!selectIgl) return; // si no hay select, no hacemos nada

  let modo = 'crear';          // 'crear' o 'editar'
  let nombreOriginal = null;   // para saber qué nombre estamos editando

  // ----- helpers de error -----
  function setFormError(msg) {
    if (!helpForm) return;
    helpForm.textContent = msg || '';
    helpForm.classList.toggle('d-none', !msg);
  }

  function setModalError(msg) {
    if (!helpModal) return;
    helpModal.textContent = msg || '';
    helpModal.classList.toggle('d-none', !msg);
  }

  async function crearIglesia(nombre) {
    const body = new URLSearchParams({ nombre });
    const resp = await fetch('/controller/IglesiaController.php?action=create', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    });
    return resp.json();
  }

  async function actualizarIglesia(nombreOriginal, nombreNuevo) {
    const body = new URLSearchParams({ nombre: nombreOriginal, nuevo: nombreNuevo });
    const resp = await fetch('/controller/IglesiaController.php?action=update', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    });
    return resp.json();
  }

  async function eliminarIglesia(nombre) {
    const body = new URLSearchParams({ nombre });
    const resp = await fetch('/controller/IglesiaController.php?action=delete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    });
    return resp.json();
  }

  // --------- ABRIR MODAL EN MODO CREAR ---------
  if (btnAgregar && modal && inputNombre) {
    btnAgregar.addEventListener('click', () => {
      modo = 'crear';
      nombreOriginal = null;
      if (modalTitulo) modalTitulo.textContent = 'Agregar iglesia';
      inputNombre.value = '';
      setFormError('');
      setModalError('');
      // data-bs-toggle ya abre el modal
    });
  }

  // --------- ABRIR MODAL EN MODO EDITAR ---------
  if (btnEditar && modal && inputNombre) {
    btnEditar.addEventListener('click', () => {
      setFormError('');
      setModalError('');
      const actual = selectIgl.value;
      if (!actual) {
        setFormError('Selecciona una iglesia para editar.');
        return;
      }
      modo = 'editar';
      nombreOriginal = actual;
      if (modalTitulo) modalTitulo.textContent = 'Editar iglesia';
      inputNombre.value = actual;
      modal.show(); // abrimos el modal manualmente
    });
  }

  // --------- GUARDAR (CREAR O EDITAR) ---------
  if (btnGuardar && inputNombre) {
    btnGuardar.addEventListener('click', async () => {
      setModalError('');
      const nombre = (inputNombre.value || '').trim();
      if (!nombre) {
        setModalError('Escribe un nombre.');
        inputNombre.focus();
        return;
      }

      btnGuardar.disabled = true;
      btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

      try {
        if (modo === 'crear') {
          const data = await crearIglesia(nombre);
          if (!data.ok) {
            setModalError(data.error || 'No se pudo guardar.');
            return;
          }
          const nuevo = data.iglesia; // {id, nombre}
          const nombreNuevo = nuevo.nombre;

          const exists = Array.from(selectIgl.options).some(opt => opt.value === nombreNuevo);
          if (!exists) {
            const opt = document.createElement('option');
            opt.value = nombreNuevo;
            opt.textContent = nombreNuevo;
            selectIgl.appendChild(opt);
          }
          selectIgl.value = nombreNuevo;

        } else if (modo === 'editar' && nombreOriginal) {
          const data = await actualizarIglesia(nombreOriginal, nombre);
          if (!data.ok) {
            setModalError(data.error || 'No se pudo actualizar.');
            return;
          }

          // actualizar opción
          const optSel = selectIgl.options[selectIgl.selectedIndex];
          if (optSel) {
            optSel.value = nombre;
            optSel.textContent = nombre;
          }
          selectIgl.value = nombre;
          nombreOriginal = nombre;
        }

        // Cerrar modal y limpiar
        modal.hide();
        inputNombre.value = '';
        setModalError('');
      } catch (e) {
        setModalError('Error de red o servidor.');
      } finally {
        btnGuardar.disabled = false;
        btnGuardar.innerHTML = '<i class="fas fa-save me-1"></i> Guardar';
      }
    });

    inputNombre.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        btnGuardar.click();
      }
    });
  }

  // --------- ELIMINAR CON MODAL BONITO ---------
  const modalEliminarEl   = document.getElementById('modalEliminarIglesia');
  const modalEliminar     = modalEliminarEl ? bootstrap.Modal.getOrCreateInstance(modalEliminarEl) : null;
  const textoEliminar     = document.getElementById('textoEliminarIglesia');
  const helpEliminar      = document.getElementById('iglesiaHelpEliminar');
  const btnConfEliminar   = document.getElementById('btnConfirmarEliminarIglesia');
  let nombreAEliminar     = null;

  function setErrorEliminar(msg) {
    if (!helpEliminar) return;
    helpEliminar.textContent = msg || '';
    helpEliminar.classList.toggle('d-none', !msg);
  }

  if (btnEliminar && modalEliminar) {
    // abrir modal con el nombre
    btnEliminar.addEventListener('click', () => {
      setFormError('');
      setErrorEliminar('');
      const actual = selectIgl.value;
      if (!actual) {
        setFormError('Selecciona una iglesia para eliminar.');
        return;
      }
      nombreAEliminar = actual;
      if (textoEliminar) {
        textoEliminar.textContent = `"${actual}"`;
      }
      modalEliminar.show();
    });
  }

  if (btnConfEliminar && modalEliminar) {
    // confirmar eliminación desde el modal
    btnConfEliminar.addEventListener('click', async () => {
      setErrorEliminar('');
      setFormError('');

      if (!nombreAEliminar) {
        setErrorEliminar('No se seleccionó ninguna iglesia.');
        return;
      }

      try {
        const data = await eliminarIglesia(nombreAEliminar);
        if (!data.ok) {
          setErrorEliminar(data.error || 'No se pudo eliminar.');
          return;
        }

        // quitar del select
        const opciones = Array.from(selectIgl.options);
        const opt = opciones.find(o => o.value === nombreAEliminar);
        if (opt) {
          selectIgl.remove(opt.index);
        }
        selectIgl.value = '';
        nombreAEliminar = null;
        modalEliminar.hide();
      } catch (e) {
        setErrorEliminar('Error de red o servidor.');
      }
    });
  }
});
