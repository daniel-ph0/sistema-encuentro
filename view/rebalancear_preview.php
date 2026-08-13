<?php // view/rebalancear_preview.php ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Previsualización de rebalanceo</title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  
  <link rel="stylesheet" href="/assets/css/estilos.css">
  <link rel="stylesheet" href="/assets/css/rebalancear_preview.css">
</head>
<body class="bg-light">
  
  <!-- Header -->
  <div class="container-fluid bg-white shadow-sm py-3 mb-4">
    <div class="container-xxl">
      <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div class="mb-2 mb-md-0">
          <h1 class="h4 mb-1 fw-bold">
            <i class="bi bi-arrow-left-right me-2"></i>
            Previsualización de rebalanceo
          </h1>
          <p class="text-muted mb-0 small">
            <i class="bi bi-gear me-1"></i>
            Los cambios no se han aplicado aún
          </p>
        </div>
        <a href="/view/ver_registros.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>
          Volver al listado
        </a>
      </div>
    </div>
  </div>

  <div class="container-xxl">
    
    <!-- Action Bar -->
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div class="d-flex gap-2 align-items-center flex-wrap">
            <button id="btnPreview" class="btn btn-primary">
              <i class="bi bi-calculator me-2"></i>
              Generar plan de rebalanceo
            </button>
            <span id="status" class="text-muted"></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Equipos Masculinos -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-primary text-white py-3">
        <h2 class="h5 mb-0">
          <i class="bi bi-people-fill me-2"></i>
          Equipos Masculinos
        </h2>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="tblH" class="table table-hover table-bordered mb-3">
            <thead class="table-light">
              <tr>
                <th>Equipo</th>
                <th class="text-center">Antes</th>
                <th class="text-center">Objetivo</th>
                <th class="text-center">Después</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">
                  <i class="bi bi-info-circle me-2"></i>
                  Presiona "Generar plan de rebalanceo" para ver los datos
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="alert alert-info mb-0">
          <i class="bi bi-info-circle me-2"></i>
          Movimientos estimados (varones): <strong id="movH">0</strong>
        </div>
      </div>
    </div>

    <!-- Equipos Femeninos -->
    <div class="card shadow-sm mb-4">
      <div class="card-header text-white py-3" style="background-color: #e83e8c;">
        <h2 class="h5 mb-0">
          <i class="bi bi-people-fill me-2"></i>
          Equipos Femeninos
        </h2>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="tblM" class="table table-hover table-bordered mb-3">
            <thead class="table-light">
              <tr>
                <th>Equipo</th>
                <th class="text-center">Antes</th>
                <th class="text-center">Objetivo</th>
                <th class="text-center">Después</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">
                  <i class="bi bi-info-circle me-2"></i>
                  Presiona "Generar plan de rebalanceo" para ver los datos
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="alert alert-info mb-0">
          <i class="bi bi-info-circle me-2"></i>
          Movimientos estimados (damas): <strong id="movM">0</strong>
        </div>
      </div>
    </div>

    <!-- Detalle de Movimientos -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-secondary text-white py-3">
        <h2 class="h5 mb-0">
          <i class="bi bi-list-check me-2"></i>
          Detalle de movimientos propuestos
        </h2>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="tblMovs" class="table table-hover table-striped table-bordered mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th class="text-center">Edad</th>
                <th class="text-center">Género</th>
                <th>Equipo Origen</th>
                <th class="text-center" style="width:60px;">
                  <i class="bi bi-arrow-right"></i>
                </th>
                <th>Equipo Destino</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="7" class="text-center text-muted py-4">
                  <i class="bi bi-info-circle me-2"></i>
                  No hay movimientos propuestos aún
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Action Footer -->
    <div class="card shadow-sm mb-5">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
          <a href="/view/ver_registros.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>
            Cancelar
          </a>
          <button id="btnApply" class="btn btn-success btn-lg" disabled>
            <i class="bi bi-check-circle me-2"></i>
            Aplicar cambios al sistema
          </button>
        </div>
      </div>
    </div>

  </div>

  <!-- Bootstrap JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- Scripts de la aplicación -->
  <script src="/assets/js/dialogs.js" defer></script>
  <script src="/assets/js/rebalanceo_preview.js?v=3" defer></script>
</body>
</html>