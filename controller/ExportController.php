<?php
// controller/ExportController.php
declare(strict_types=1);

require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../model/Persona.php';

class ExportController
{
    public static function csv(): void
    {
        // Filtros como en el listado
        $filtros = [];
        if (!empty($_GET['search']))  $filtros['search']  = trim($_GET['search']);
        if (!empty($_GET['genero']) && in_array($_GET['genero'], ['hombre','mujer'], true)) $filtros['genero'] = $_GET['genero'];
        if (!empty($_GET['equipo']))  $filtros['equipo']  = $_GET['equipo'];
        if (!empty($_GET['iglesia'])) $filtros['iglesia'] = $_GET['iglesia'];

        // Whitelist de columnas
        $allowed = [
            'id'               => ['ID',                         fn($r)=> (int)$r['id']],
            'nombre_apellido'  => ['Nombre y Apellido',          fn($r)=> (string)$r['nombre_apellido']],
            'edad'             => ['Edad',                       fn($r)=> (int)$r['edad']],
            'iglesia'          => ['Iglesia',                    fn($r)=> (string)$r['iglesia']],
            'genero'           => ['Género',                     fn($r)=> (string)$r['genero']],
            'estado_civil'     => ['Estado Civil',               fn($r)=> (string)$r['estado_civil']],
            'padre_espiritual' => ['Nombre Padre Espiritual',    fn($r)=> (string)($r['padre_espiritual'] ?? '')],
            'medicacion'       => ['Medicación',                 fn($r)=> (string)$r['medicacion']],
            'equipo'           => ['Equipo',                     fn($r)=> (string)($r['equipo'] ?? '')],
            'monto_pago'       => ['Monto de Pago',              fn($r)=> number_format((float)$r['monto_pago'], 2, '.', '')],
        ];

        // Alias opcionales
        $alias = [
            'nombre' => 'nombre_apellido',
            'monto'  => 'monto_pago',
            'padre'  => 'padre_espiritual',
            'med'    => 'medicacion',
        ];

        $defaultCols = array_keys($allowed);

        // Normalizar 'cols' (string "a,b" o array cols[]=a)
        $colsProvided = array_key_exists('cols', $_GET);
        $rawCols = $_GET['cols'] ?? null;

        if ($rawCols === null || $rawCols === '') {
            $cols = $defaultCols;
        } else {
            if (is_array($rawCols)) {
                $parts = $rawCols;
            } else {
                $parts = preg_split('/[,\s]+/', (string)$rawCols, -1, PREG_SPLIT_NO_EMPTY);
            }
            $cols = [];
            foreach ($parts as $c) {
                $k = trim((string)$c);
                if ($k === '') continue;
                if (isset($alias[$k])) $k = $alias[$k];
                if (isset($allowed[$k])) $cols[] = $k;
            }
            if ($colsProvided && count($cols) === 0) {
                http_response_code(400);
                header('Content-Type: text/plain; charset=utf-8');
                echo "Ninguna columna válida en 'cols'. Usa: ".implode(',', $defaultCols);
                exit;
            }
            $cols = array_values(array_unique($cols));
        }

        // Traer datos base (por filtros)
        $rows = Persona::listar($filtros, 100000, 0, 'id', 'ASC');

        // --- NUEVO: limitar por 'ids' si vienen seleccionados ---
        $selectedIds = [];
        if (isset($_GET['ids'])) {
            $rawIds = $_GET['ids'];
            $parts = is_array($rawIds) ? $rawIds
                    : preg_split('/[,\s]+/', (string)$rawIds, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $p) {
                $v = (int)$p;
                if ($v > 0) $selectedIds[] = $v;
            }
            $selectedIds = array_values(array_unique($selectedIds));
            if ($selectedIds) {
                $map = array_flip($selectedIds);
                $rows = array_values(array_filter($rows, fn($r) => isset($map[(int)$r['id']])));
            }
        }
        // --- FIN NUEVO ---

        // Salida CSV UTF-8 con BOM
        $fn = 'miembros_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$fn.'"');
        echo "\xEF\xBB\xBF"; // BOM
        $out = fopen('php://output', 'w');

        // Encabezados
        fputcsv($out, array_map(fn($c)=>$allowed[$c][0], $cols));

        // Filas
        foreach ($rows as $r) {
            $line = [];
            foreach ($cols as $c) {
                $line[] = (string) $allowed[$c][1]($r);
            }
            fputcsv($out, $line);
        }

        fclose($out);
        exit;
    }
}

// Router mínimo
if (php_sapi_name() !== 'cli') {
    $action = $_GET['action'] ?? '';
    if ($action === 'csv') ExportController::csv();
}
