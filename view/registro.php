<?php 
// view/registro.php
require_once __DIR__ . '/../model/Persona.php';
require_once __DIR__ . '/../model/Iglesia.php';

$editId  = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = $editId ? Persona::obtenerPorId($editId) : null;

// >> equipo actual para precargar el preview
$equipoPreview = $editRow['equipo'] ?? '';

// Iglesias dinámicas desde la BD
$iglesias = Iglesia::listar() ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $editRow ? 'Editar miembro' : 'Nuevo miembro' ?></title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  
  <link rel="stylesheet" href="/assets/css/registro.css">
</head>
<body class="bg-light">

<!-- Header Principal -->
<div class="container-fluid header-marino py-4 mb-4">
  <div class="container-lg">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div class="text-center flex-grow-1">
        <h1 class="h3 mb-2 fw-bold text-white">
          <i class="bi bi-<?= $editRow ? 'pencil-square' : 'person-plus' ?> me-2"></i>
          <?= $editRow ? 'Editar miembro' : 'Nuevo miembro' ?>
        </h1>
        <p class="text-white mb-0" style="opacity: 0.9;">
          <i class="bi bi-info-circle me-1"></i>
          Complete la información del miembro de la congregación
        </p>
      </div>
      <a href="/view/ver_registros.php" class="btn btn-light position-absolute end-0 me-4">
        <i class="bi bi-arrow-left me-1"></i>
        Volver
      </a>
    </div>
  </div>
</div>

<div class="container-lg">
  <!-- Tarjeta del Formulario -->
  <div class="card shadow-sm mb-5">
    <div class="card-body p-4">
      <form method="post" action="/controller/RegistroController.php?action=<?= $editRow ? 'actualizar' : 'crear' ?>">
        <?php if ($editRow): ?>
          <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <?php endif; ?>

        <div class="row">
          <!-- COLUMNA IZQUIERDA -->
          <div class="col-lg-6">
            
            <!-- Sección: Información Personal -->
            <div class="form-section">
              <h5 class="section-title">
                <i class="bi bi-person-badge me-2"></i>
                Información Personal
              </h5>
              
              <!-- Nombre completo -->
              <div class="mb-3">
                <label for="nombre_apellido" class="form-label required-field">
                  <i class="bi bi-person me-1"></i> Nombre y apellido
                </label>
                <input type="text" 
                       class="form-control" 
                       id="nombre_apellido"
                       name="nombre_apellido" 
                       required 
                       value="<?= htmlspecialchars($editRow['nombre_apellido'] ?? '') ?>"
                       placeholder="Ingrese el nombre completo">
              </div>

              <!-- Género -->
              <div class="mb-3">
                <label for="genero" class="form-label required-field">
                  <i class="bi bi-gender-ambiguous me-1"></i> Género
                </label>
                <select class="form-select" name="genero" id="genero" required>
                  <option value="">Seleccione el género</option>
                  <option value="hombre" <?= ($editRow['genero'] ?? '')==='hombre'?'selected':'' ?>>
                    Hombre
                  </option>
                  <option value="mujer"  <?= ($editRow['genero'] ?? '')==='mujer'?'selected':'' ?>>
                    Mujer
                  </option>
                </select>
              </div>

              <!-- Edad -->
              <div class="mb-3">
                <label for="edad" class="form-label required-field">
                  <i class="bi bi-cake2 me-1"></i> Edad
                </label>
                <input type="number" 
                       class="form-control" 
                       name="edad" 
                       id="edad" 
                       min="0" 
                       max="120" 
                       required
                       value="<?= htmlspecialchars($editRow['edad'] ?? '') ?>"
                       placeholder="Años">
              </div>

              <!-- Estado civil -->
              <div class="mb-3">
                <label for="estado_civil" class="form-label required-field">
                  <i class="bi bi-heart me-1"></i> Estado civil
                </label>
                <?php $ecs = ['soltero/a','casado/a','viudo/a','unión libre']; $sel = $editRow['estado_civil'] ?? ''; ?>
                <select class="form-select" name="estado_civil" id="estado_civil" required>
                  <option value="">Seleccione estado civil</option>
                  <?php foreach ($ecs as $ec): ?>
                    <option value="<?= $ec ?>" <?= $sel===$ec?'selected':'' ?>><?= ucfirst($ec) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Padre espiritual -->
              <div class="mb-3">
                <label for="padre_espiritual" class="form-label">
                  <i class="bi bi-person-heart me-1"></i> Padre espiritual 
                  <small class="text-muted">(opcional)</small>
                </label>
                <input type="text" 
                       class="form-control" 
                       id="padre_espiritual"
                       name="padre_espiritual" 
                       value="<?= htmlspecialchars($editRow['padre_espiritual'] ?? '') ?>"
                       placeholder="Nombre del padre espiritual">
              </div>
            </div>

          </div>

          <!-- COLUMNA DERECHA -->
          <div class="col-lg-6">
            
            <!-- Sección: Asignación de Iglesia y Equipo -->
            <div class="form-section">
              <h5 class="section-title">
                <i class="bi bi-building me-2"></i>
                Asignación de Iglesia y Equipo
              </h5>
              
              <!-- Iglesia con botones de gestión -->
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label for="iglesia" class="form-label required-field mb-0">
                    <i class="bi bi-building-fill me-1"></i> Iglesia
                  </label>
                  <div class="btn-group btn-group-sm" role="group">
                    <button type="button"
                            id="btnAbrirModalIglesia"
                            class="btn btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#modalIglesia"
                            title="Agregar iglesia">
                      <i class="bi bi-plus-lg"></i>
                    </button>
                    <button type="button"
                            id="btnEditarIglesia"
                            class="btn btn-outline-secondary"
                            title="Editar iglesia">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button"
                            id="btnEliminarIglesia"
                            class="btn btn-outline-danger"
                            title="Eliminar iglesia">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </div>

                <?php $selI = $editRow['iglesia'] ?? ''; ?>
                <select class="form-select" name="iglesia" id="iglesia" required>
                  <option value="">Seleccione la iglesia</option>
                  <?php foreach ($iglesias as $i): ?>
                    <?php
                      $nombreIglesia = is_array($i)
                        ? ($i['nombre'] ?? $i['iglesia'] ?? '')
                        : $i;
                      if (!$nombreIglesia) continue;
                    ?>
                    <option value="<?= htmlspecialchars($nombreIglesia) ?>"
                      <?= $selI === $nombreIglesia ? 'selected' : '' ?>>
                      <?= htmlspecialchars($nombreIglesia) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <small id="iglesiaHelp" class="text-danger d-none"></small>
              </div>

              <!-- Preview del equipo -->
              <div class="mb-3">
                <label for="equipo_preview" class="form-label equipo-label">
                  <i class="bi bi-people me-1"></i> Equipo asignado
                </label>
                <div class="input-group">
                  <span class="input-group-text bg-light">
                    <i class="bi bi-gear"></i>
                  </span>
                  <input type="text"
                         class="form-control bg-light"
                         id="equipo_preview"
                         value="<?= htmlspecialchars($equipoPreview) ?>"
                         placeholder="<?= $equipoPreview ?: 'Se asignará automáticamente' ?>"
                         readonly>
                </div>
                <small class="text-muted d-block mt-1">
                  <i class="bi bi-info-circle me-1"></i> El equipo se calcula según género y edad
                </small>
              </div>
            </div>

            <!-- Sección: Información Financiera -->
            <div class="form-section">
              <h5 class="section-title">
                <i class="bi bi-cash-coin me-2"></i>
                Información Financiera
              </h5>
              
              <!-- Monto de pago -->
              <div class="mb-3">
                <label for="monto_pago" class="form-label">
                  <i class="bi bi-currency-dollar me-1"></i> Monto de pago
                </label>
                <div class="input-group">
                  <span class="input-group-text">$</span>
                  <input type="number" 
                         class="form-control" 
                         step="0.01" 
                         min="0" 
                         id="monto_pago"
                         name="monto_pago"
                         value="<?= htmlspecialchars($editRow['monto_pago'] ?? '0') ?>"
                         placeholder="0.00">
                  <span class="input-group-text">MXN</span>
                </div>
                <small class="text-muted d-block mt-1">
                  <i class="bi bi-info-circle me-1"></i> Monto en pesos mexicanos
                </small>
              </div>
            </div>

          </div>
        </div>

        <!-- Sección: Información Médica (Centrada abajo) -->
        <div class="row mt-4">
          <div class="col-12">
            <div class="form-section-center">
              <h5 class="section-title-center">
                <i class="bi bi-heart-pulse me-2"></i>
                Información Médica
              </h5>
              
              <div class="row justify-content-center">
                <div class="col-lg-5">
                  <!-- Medicación -->
                  <div class="mb-3">
                    <label for="medicacion" class="form-label required-field">
                      <i class="bi bi-prescription2 me-1"></i> ¿Toma medicación?
                    </label>
                    <?php $med = $editRow['medicacion'] ?? 'no'; ?>
                    <select class="form-select" name="medicacion" id="medicacion" required>
                      <option value="no"  <?= $med==='no'?'selected':'' ?>>No</option>
                      <option value="sí"  <?= $med==='sí'?'selected':'' ?>>Sí</option>
                    </select>
                  </div>
                </div>
                
                <div class="col-lg-5">
                  <!-- Detalle medicación -->
                  <div class="mb-3">
                    <label for="medicacion_detalle" class="form-label">
                      <i class="bi bi-clipboard2-pulse me-1"></i> Detalle medicación 
                      <small class="text-muted">(opcional)</small>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="medicacion_detalle"
                           name="medicacion_detalle" 
                           value="<?= htmlspecialchars($editRow['medicacion_detalle'] ?? '') ?>"
                           placeholder="Especifique la medicación">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Botones de acción (Centrados) -->
        <div class="row mt-4 pt-4">
          <div class="col-12 d-flex justify-content-center gap-3">
            <a href="/view/ver_registros.php" class="btn btn-outline-secondary btn-lg px-5">
              Cancelar
            </a>
            <button type="submit" class="btn btn-primary btn-lg px-5">
              Guardar
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal agregar/editar iglesia -->
<div class="modal fade" id="modalIglesia" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalIglesiaTitulo">
          <i class="bi bi-building-add me-2"></i>
          Agregar iglesia
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="nuevaIglesiaNombre" class="form-label">
            <i class="bi bi-building me-1"></i> Nombre de la iglesia
          </label>
          <input type="text" 
                 class="form-control" 
                 id="nuevaIglesiaNombre" 
                 placeholder="Ej. 6ta IAFCJ">
          <small id="iglesiaHelpModal" class="text-danger d-none"></small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          Cancelar
        </button>
        <button type="button" class="btn btn-primary" id="btnGuardarIglesia">
          <i class="bi bi-check-circle me-1"></i> Guardar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar iglesia -->
<div class="modal fade" id="modalEliminarIglesia" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">
          <i class="bi bi-exclamation-triangle me-2"></i> Eliminar iglesia
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">¿Seguro que quieres eliminar la iglesia:</p>
        <p class="fw-bold fs-5 text-danger mb-3" id="textoEliminarIglesia"></p>
        <div class="alert alert-warning mb-2">
          <i class="bi bi-info-circle me-1"></i>
          <small>Solo se puede eliminar si no hay miembros asignados a esta iglesia.</small>
        </div>
        <small id="iglesiaHelpEliminar" class="text-danger d-none d-block"></small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          Cancelar
        </button>
        <button type="button" class="btn btn-danger" id="btnConfirmarEliminarIglesia">
          <i class="bi bi-trash me-1"></i> Eliminar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal de éxito -->
<div class="modal fade" id="modalGuardado" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">
          <i class="bi bi-check-circle me-2"></i> Operación exitosa
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body text-center py-4">
        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
        <p class="mt-3 mb-0 fs-5">Datos guardados correctamente</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success" data-bs-dismiss="modal">
          Aceptar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script para modal de éxito -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const params = new URLSearchParams(window.location.search);
  if (params.get('ok') === '1') {
    const modalEl = document.getElementById('modalGuardado');
    if (modalEl && typeof bootstrap !== 'undefined') {
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
      params.delete('ok');
      const nuevaUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
      window.history.replaceState({}, '', nuevaUrl);
    }
  }
});
</script>

<!-- JS del registro y de iglesias -->
<script src="/assets/js/registro.js?v=3" defer></script>
<script src="/assets/js/iglesias.js?v=3" defer></script>
</body>
</html>