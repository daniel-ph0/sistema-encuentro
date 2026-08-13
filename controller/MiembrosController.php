<?php
// controller/MiembrosController.php
declare(strict_types=1);

require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../model/Persona.php';

class MiembrosController
{
    // Puedes ajustar estos objetivos aquí (presentación/estadística)
    private const TARGET_MIN = 22;
    private const TARGET_MAX = 23;

    public static function index(): void
    {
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

        // Datos principales
        $total = Persona::contar($filtros);
        $rows  = Persona::listar($filtros, $perPage, $offset, 'equipo', 'ASC');
        $pages = max(1, (int)ceil($total / $perPage));

        // Salud / combos
        $conteoH = Persona::conteoPorEquipo('hombre');
        $conteoM = Persona::conteoPorEquipo('mujer');

        $equiposConteo = Persona::conteoPorEquipo();
        $equipos = array_map(fn($r) => $r['equipo'], $equiposConteo);

        $iglesiasPermitidas = [
          '1ra IAFCJ','2da IAFCJ','3ra IAFCJ','4ta IAFCJ','5ta IAFCJ',
          'Misión de la Región 200','Misión Pedregal','Misión Cuna Maya'
        ];

        // Para armar querystring en la vista sin leer $_GET allí
        $currentQuery = $_GET;
        unset($currentQuery['page']);

        // Exponer variables a la vista
        $TARGET_MIN = self::TARGET_MIN;
        $TARGET_MAX = self::TARGET_MAX;

        // Render
        require __DIR__ . '/../view/ver_registros.php';
    }
}

// Router mínimo del controlador
if (php_sapi_name() !== 'cli') {
    $action = $_GET['action'] ?? 'index';
    if ($action === 'index') {
        MiembrosController::index();
    } else {
        http_response_code(404);
        echo 'Acción no encontrada';
    }
}
