<?php 
// view/ver_registros.php
require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../model/Persona.php';
require_once __DIR__ . '/../model/Iglesia.php';

// ---------- Objetivo por equipo ----------
const TARGET_MIN = 22;
const TARGET_MAX = 23;

$conteoH  = Persona::conteoPorEquipo('hombre');
$conteoM  = Persona::conteoPorEquipo('mujer');
$iglesias = Iglesia::listar();

function badgeClassByCount(int $n): string {
  if ($n >= TARGET_MIN && $n <= TARGET_MAX) return 'ok';
  $dist = min(abs($n - TARGET_MIN), abs($n - TARGET_MAX));
  if ($dist <= 2) return 'warn';
  return 'err';
}

// ---------- Filtros y paginación ----------
$search  = trim($_GET['search'] ?? '');
$genero  = $_GET['genero'] ?? '';
$equipo  = $_GET['equipo'] ?? '';
$iglesia = $_GET['iglesia'] ?? '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$filtros = array_filter([
  'search'  => $search !== '' ? $search : null,
  'genero'  => in_array($genero, ['hombre','mujer'], true) ? $genero : null,
  'equipo'  => $equipo !== '' ? $equipo : null,
  'iglesia' => $iglesia !== '' ? $iglesia : null,
], fn($v) => $v !== null && $v !== '');

$total = Persona::contar($filtros);
$rows  = Persona::listar($filtros, $perPage, $offset, 'equipo', 'ASC');
$pages = max(1, (int)ceil($total / $perPage));

// combos de equipos
$equiposConteo = Persona::conteoPorEquipo();
$equipos = array_map(fn($r) => $r['equipo'], $equiposConteo);

function qs(array $merge = []): string {
  $q = $_GET;
  unset($q['page']);
  $q = array_merge($q, $merge);
  return http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Miembros - Listado</title>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Estilos personalizados -->
  <link rel="stylesheet" href="/assets/css/ver_registro.css">
</head>
<body class="bg-light">

<div class="container-fluid py-4">

  <!-- Header Centrado -->
  <div class="container-fluid header-marino py-4 mb-4">
    <div class="container-lg">
      <div class="text-center mb-3">
        <h2 class="mb-2">
          <i class="bi bi-people-fill me-2"></i>Listado de miembros
        </h2>
        <p class="text-muted mb-0">
          <i class="bi bi-gear-fill me-1"></i>Administración de registros y salud de equipos
        </p>
      </div>
      <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn btn-success" onclick="location.href='/view/registro.php'">
          <i class="bi bi-plus-circle me-1"></i> Nuevo registro
        </button>
        <button type="button" class="btn btn-outline-secondary" onclick="window.location.reload()">
          <i class="bi bi-arrow-clockwise me-1"></i> Refrescar
        </button>
      </div>
    </div>
  </div>

  <!-- Salud de equipos -->
  <div class="row g-4 mb-4">
    <!-- Equipos Hombres -->
    <div class="col-lg-6">
      <div class="card shadow-custom h-100">
        <div class="card-header bg-primary text-white">
          <div class="d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">
              <i class="bi bi-person-fill me-2"></i>Equipos Masculinos
            </h5>
            <span class="badge bg-light text-primary fs-6">
              <?php $totalH = array_sum(array_column($conteoH, 'total')); echo $totalH; ?>
            </span>
          </div>
        </div>
        <div class="card-body">
          <div class="alert alert-light mb-3">
            <i class="bi bi-target me-1"></i>
            <strong>Objetivo:</strong> <?= TARGET_MIN ?>–<?= TARGET_MAX ?> integrantes por equipo
          </div>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach ($conteoH as $r): $eq = $r['equipo']; $n = (int)$r['total']; ?>
              <span class="badge badge-team <?= badgeClassByCount($n) ?>" data-equipo="<?= htmlspecialchars($eq) ?>">
                <i class="bi bi-people-fill me-1"></i>
                <?= htmlspecialchars($eq) ?>: <strong><?= $n ?></strong>
              </span>
            <?php endforeach; ?>
          </div>
          <hr class="my-3">
          <div class="d-flex align-items-center justify-content-between">
            <span class="text-muted">
              <i class="bi bi-calculator me-1"></i>Total de hombres:
            </span>
            <span class="badge bg-info fs-5"><?= $totalH ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Equipos Mujeres -->
    <div class="col-lg-6">
      <div class="card shadow-custom h-100">
        <div class="card-header bg-success text-white">
          <div class="d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">
              <i class="bi bi-person-fill me-2"></i>Equipos Femeninos
            </h5>
            <span class="badge bg-light text-danger fs-6">
              <?php $totalM = array_sum(array_column($conteoM, 'total')); echo $totalM; ?>
            </span>
          </div>
        </div>
        <div class="card-body">
          <div class="alert alert-light mb-3">
            <i class="bi bi-target me-1"></i>
            <strong>Objetivo:</strong> <?= TARGET_MIN ?>–<?= TARGET_MAX ?> integrantes por equipo
          </div>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach ($conteoM as $r): $eq = $r['equipo']; $n = (int)$r['total']; ?>
              <span class="badge badge-team <?= badgeClassByCount($n) ?>" data-equipo="<?= htmlspecialchars($eq) ?>">
                <i class="bi bi-people-fill me-1"></i>
                <?= htmlspecialchars($eq) ?>: <strong><?= $n ?></strong>
              </span>
            <?php endforeach; ?>
          </div>
          <hr class="my-3">
          <div class="d-flex align-items-center justify-content-between">
            <span class="text-muted">
              <i class="bi bi-calculator me-1"></i>Total de mujeres:
            </span>
            <span class="badge bg-info fs-5"><?= $totalM ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filtros + Acciones -->
  <div class="card shadow-custom mb-4">
    <div class="card-body">
      <h5 class="mb-3">
        <i class="bi bi-funnel-fill me-2"></i>Filtros de búsqueda
      </h5>
      
      <form method="get" action="" class="row g-3">
        <div class="col-md-3">
          <label for="search" class="form-label">
            <i class="bi bi-search me-1"></i>Buscar
          </label>
          <input type="text" id="search" name="search" class="form-control"
                 placeholder="Nombre o padre espiritual..." value="<?= htmlspecialchars($search) ?>">
        </div>

        <div class="col-md-2">
          <label for="genero" class="form-label">
            <i class="bi bi-gender-ambiguous me-1"></i>Género
          </label>
          <select name="genero" id="genero" class="form-select">
            <option value="">Todos</option>
            <option value="hombre" <?= $genero==='hombre'?'selected':'' ?>>Hombre</option>
            <option value="mujer"  <?= $genero==='mujer'?'selected':'' ?>>Mujer</option>
          </select>
        </div>

        <div class="col-md-2">
          <label for="equipo" class="form-label">
            <i class="bi bi-people me-1"></i>Equipo
          </label>
          <select name="equipo" id="equipo" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($equipos as $eq): ?>
              <option value="<?= htmlspecialchars($eq) ?>" <?= $eq === $equipo ? 'selected':'' ?>>
                <?= htmlspecialchars($eq) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label for="iglesia" class="form-label">
            <i class="bi bi-building me-1"></i>Iglesia
          </label>
          <div class="input-group">
            <select name="iglesia" id="iglesia" class="form-select">
              <option value="">Todas</option>
              <?php foreach ($iglesias as $igl): $nombre = $igl['nombre']; ?>
                <option value="<?= htmlspecialchars($nombre) ?>" <?= $nombre === $iglesia ? 'selected' : '' ?>>
                  <?= htmlspecialchars($nombre) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="button" id="btnAbrirModalIglesia" class="btn btn-success" title="Agregar iglesia"
                    data-bs-toggle="modal" data-bs-target="#modalIglesia">
              <i class="bi bi-plus-circle"></i>
            </button>
            <button type="button" id="btnEditarIglesia" class="btn btn-outline-secondary" title="Editar iglesia">
              <i class="bi bi-pencil"></i>
            </button>
            <button type="button" id="btnEliminarIglesia" class="btn btn-outline-danger" title="Eliminar iglesia">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>

        <div class="col-md-2">
          <label class="form-label d-block">&nbsp;</label>
          <div class="btn-group w-100" role="group">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <a href="?" class="btn btn-outline-secondary" title="Limpiar filtros">
              <i class="bi bi-x-circle"></i>
            </a>
          </div>
        </div>
      </form>

      <hr class="my-4">

      <!-- Acciones rápidas -->
      <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
        <div class="btn-group" role="group">
          <a href="/view/registro.php" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>Nuevo registro
          </a>
          <a id="btnExport" class="btn btn-outline-primary"
             data-base="/controller/ExportController.php?action=csv&<?= qs() ?>"
             href="/controller/ExportController.php?action=csv&<?= qs() ?>">
            <i class="bi bi-download me-1"></i>Exportar CSV
          </a>
          <a href="/controller/DatabaseController.php?action=download" class="btn btn-outline-secondary">
            <i class="bi bi-hdd-stack me-1"></i>Descargar BD
          </a>
          <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalImportDB">
            <i class="bi bi-upload me-1"></i>Importar BD
          </button>
        </div>
        <button id="btnPreview" class="btn btn-primary">
          <i class="bi bi-eye me-2"></i>Previsualizar rebalanceo
        </button>
      </div>

      <!-- Picker de columnas CSV -->
      <div class="card mt-4 border-0" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="fw-semibold">
              <i class="bi bi-file-earmark-spreadsheet me-2"></i>Columnas del CSV
            </div>
            <div class="btn-group btn-group-sm">
              <button type="button" id="csv-all" class="btn btn-light">
                <i class="bi bi-check-all me-1"></i>Todos
              </button>
              <button type="button" id="csv-none" class="btn btn-light">
                <i class="bi bi-x-lg me-1"></i>Ninguno
              </button>
            </div>
          </div>
          <div id="csv-cols" class="row g-3">
            <?php
              $cols = [
                'id'=>'ID','nombre_apellido'=>'Nombre y Apellido','edad'=>'Edad',
                'iglesia'=>'Iglesia','genero'=>'Género','estado_civil'=>'Estado Civil',
                'padre_espiritual'=>'Padre Espiritual','medicacion'=>'Medicación',
                'equipo'=>'Equipo','monto_pago'=>'Monto de Pago',
              ];
              foreach ($cols as $k=>$label):
            ?>
              <div class="col-md-6 col-lg-4 col-xl-3">
                <label class="form-check">
                  <input class="form-check-input csv-col" type="checkbox" data-col="<?= $k ?>" checked>
                  <span class="form-check-label"><?= $label ?></span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Resumen de filtros -->
  <?php if ($genero || $equipo || $iglesia || $search): ?>
    <div class="alert alert-info mb-4">
      <div class="d-flex align-items-center">
        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
        <div class="flex-grow-1">
          <strong>Filtros activos:</strong> <?= $total ?> resultados
          <div class="d-flex flex-wrap gap-2 mt-2">
            <?php if ($genero): ?><span class="badge bg-secondary"><i class="bi bi-gender-ambiguous me-1"></i><?= ucfirst($genero) ?></span><?php endif; ?>
            <?php if ($equipo): ?><span class="badge bg-secondary"><i class="bi bi-people me-1"></i><?= htmlspecialchars($equipo) ?></span><?php endif; ?>
            <?php if ($iglesia): ?><span class="badge bg-secondary"><i class="bi bi-building me-1"></i><?= htmlspecialchars($iglesia) ?></span><?php endif; ?>
            <?php if ($search): ?><span class="badge bg-secondary"><i class="bi bi-search me-1"></i><?= htmlspecialchars($search) ?></span><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-light mb-4">
      <i class="bi bi-list-check me-2"></i>Mostrando <strong><?= $total ?></strong> registros totales
    </div>
  <?php endif; ?>

  <!-- Tabla con selección -->
  <div class="card shadow-custom">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-dark">
            <tr>
              <th class="text-center" style="width:50px; white-space:nowrap;">
                <input type="checkbox" id="checkAll" class="form-check-input" title="Seleccionar todo">
              </th>
              <th style="width:70px; white-space:nowrap;">ID</th>
              <th style="min-width:180px; white-space:nowrap;">NOMBRE</th>
              <th style="min-width:100px; white-space:nowrap;">GÉNERO</th>
              <th style="min-width:80px; white-space:nowrap;">EDAD</th>
              <th style="min-width:120px; white-space:nowrap;">ESTADO CIVIL</th>
              <th style="min-width:180px; white-space:nowrap;">PADRE ESPIRITUAL</th>
              <th style="min-width:150px; white-space:nowrap;">IGLESIA</th>
              <th style="min-width:140px; white-space:nowrap;">EQUIPO</th>
              <th style="min-width:100px; white-space:nowrap;">MEDIC.</th>
              <th style="min-width:200px; white-space:nowrap;">DETALLE MEDICACIÓN</th>
              <th style="min-width:100px; white-space:nowrap;">MONTO</th>
              <th class="text-center" style="width:120px; white-space:nowrap;">ACCIONES</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$rows): ?>
            <tr>
              <td colspan="13" class="text-center py-5">
                <i class="bi bi-inbox display-1 text-muted d-block mb-3"></i>
                <p class="text-muted mb-0">No se encontraron resultados</p>
              </td>
            </tr>
          <?php else: foreach ($rows as $r): $rid=(int)$r['id']; ?>
            <tr>
              <td class="text-center">
                <input type="checkbox" class="form-check-input row-select" value="<?= $rid ?>">
              </td>
              <td><span class="badge bg-light">#<?= $rid ?></span></td>
              <td class="fw-semibold"><?= htmlspecialchars($r['nombre_apellido']) ?></td>
              <td>
                <i class="bi bi-<?= $r['genero']==='hombre'?'person':'person-dress' ?> me-1"></i>
                <?= ucfirst($r['genero']) ?>
              </td>
              <td><?= (int)$r['edad'] ?> años</td>
              <td><?= htmlspecialchars($r['estado_civil']) ?></td>
              <td class="text-muted"><small><?= htmlspecialchars($r['padre_espiritual'] ?? 'N/A') ?></small></td>
              <td><small><?= htmlspecialchars($r['iglesia']) ?></small></td>
              <td>
                <span class="badge bg-info">
                  <i class="bi bi-people-fill me-1"></i><?= htmlspecialchars($r['equipo'] ?? 'Sin equipo') ?>
                </span>
              </td>
              <td>
                <?php if (($r['medicacion'] ?? '') === 'si' || ($r['medicacion'] ?? '') === 'sí'): ?>
                  <span class="badge bg-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i>Sí</span>
                <?php else: ?>
                  <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>No</span>
                <?php endif; ?>
              </td>
              <td><small class="text-muted"><?= htmlspecialchars($r['medicacion_detalle'] ?? '-') ?></small></td>
              <td class="fw-bold text-success">$<?= number_format((float)$r['monto_pago'], 2) ?></td>
              <td class="text-center">
                <div class="btn-group btn-group-sm" role="group">
                  <a href="/view/registro.php?edit=<?= $rid ?>" class="btn btn-outline-primary" title="Editar">
                    <i class="bi bi-pencil-fill"></i>
                  </a>
                  <a href="#" class="btn btn-outline-danger btn-delete-miembro" title="Eliminar"
                     data-id="<?= $rid ?>"
                     data-nombre="<?= htmlspecialchars($r['nombre_apellido'], ENT_QUOTES) ?>"
                     data-href="/controller/RegistroController.php?action=eliminar&id=<?= $rid ?>">
                    <i class="bi bi-trash-fill"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Paginación -->
  <?php if ($pages > 1): ?>
    <div class="d-flex justify-content-center mt-4">
      <nav><ul class="pagination">
        <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="?<?= qs(['page'=>$page-1]) ?>"><i class="bi bi-chevron-left"></i> Anterior</a></li>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
          <li class="page-item <?= $p==$page?'active':'' ?>">
            <?php if ($p==$page): ?><span class="page-link"><?= $p ?></span>
            <?php else: ?><a class="page-link" href="?<?= qs(['page'=>$p]) ?>"><?= $p ?></a><?php endif; ?>
          </li>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
          <li class="page-item"><a class="page-link" href="?<?= qs(['page'=>$page+1]) ?>">Siguiente <i class="bi bi-chevron-right"></i></a></li>
        <?php endif; ?>
      </ul></nav>
    </div>
  <?php endif; ?>

</div>

<!-- Modal agregar/editar iglesia -->
<div class="modal fade" id="modalIglesia" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content shadow-custom">
      <div class="modal-header">
        <h5 class="modal-title" id="modalIglesiaTitulo"><i class="bi bi-building-add me-2"></i>Agregar iglesia</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="nuevaIglesiaNombre" class="form-label">Nombre de la iglesia</label>
          <input type="text" class="form-control" id="nuevaIglesiaNombre" placeholder="Ej. 6ta IAFCJ">
          <small id="iglesiaHelp" class="text-danger d-none"></small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnGuardarIglesia"><i class="bi bi-save me-1"></i>Guardar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar iglesia -->
<div class="modal fade" id="modalEliminarIglesia" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content shadow-custom">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Eliminar iglesia</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">¿Seguro que quieres eliminar la iglesia <strong id="textoEliminarIglesia"></strong>?</p>
        <small id="iglesiaHelpEliminar" class="text-danger mt-2 d-none"></small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" id="btnConfirmarEliminarIglesia"><i class="bi bi-trash3 me-1"></i>Eliminar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar miembro -->
<div class="modal fade" id="modalEliminarMiembro" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content shadow-custom">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="bi bi-trash3 me-2"></i>Eliminar miembro</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">¿Eliminar a <strong id="textoEliminarMiembro"></strong> (ID <span id="textoEliminarMiembroId"></span>)?</p>
        <p class="mb-0 text-muted">Esta acción <strong>no se puede deshacer</strong>.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" id="btnConfirmarEliminarMiembro"><i class="bi bi-trash3 me-1"></i>Eliminar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal importar BD -->
<div class="modal fade" id="modalImportDB" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content shadow-custom" method="post" action="/controller/DatabaseController.php?action=import" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Importar base de datos</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Selecciona un archivo <code>.sqlite</code> o <code>.db</code></p>
        <input type="file" class="form-control" name="db_file" accept=".sqlite,.db" required>
        <p class="small text-muted mt-2 mb-0"><strong>Nota:</strong> Haz un respaldo antes de importar.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Importar</button>
      </div>
    </form>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<!-- Scripts -->
<script src="/assets/js/ver_registros.js" defer></script>
<script src="/assets/js/rebalanceo_preview.js" defer></script>
<script src="/assets/js/export_csv.js" defer></script>
<script src="/assets/js/iglesias.js" defer></script>

<!-- Script para manejar el modal de eliminar miembro -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Modal de Bootstrap
  var modalMiembroEl = document.getElementById('modalEliminarMiembro');
  var modalMiembro   = modalMiembroEl ? new bootstrap.Modal(modalMiembroEl) : null;

  var nombreSpan = document.getElementById('textoEliminarMiembro');
  var idSpan     = document.getElementById('textoEliminarMiembroId');
  var btnConfirm = document.getElementById('btnConfirmarEliminarMiembro');

  var deleteUrlActual = null;

  // Delegación de eventos para todos los botones de eliminar
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-delete-miembro');
    if (!btn) return;

    e.preventDefault();

    if (!modalMiembro) return;

    deleteUrlActual = btn.getAttribute('data-href') || '#';

    if (nombreSpan) {
      nombreSpan.textContent = btn.getAttribute('data-nombre') || '';
    }
    if (idSpan) {
      idSpan.textContent = btn.getAttribute('data-id') || '';
    }

    modalMiembro.show();
  });

  if (btnConfirm) {
    btnConfirm.addEventListener('click', function () {
      if (deleteUrlActual && deleteUrlActual !== '#') {
        window.location.href = deleteUrlActual;
      }
    });
  }
});
</script>

</body>
</html>
