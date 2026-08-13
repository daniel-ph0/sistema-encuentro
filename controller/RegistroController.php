<?php
// controller/RegistroController.php
declare(strict_types=1);

require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../model/Persona.php';
require_once __DIR__ . '/../model/Equipo.php'; // lógica de equipo centralizada

class RegistroController
{
    public static function crear(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::redirect('/view/registro.php?error=method');
        }

        // Sanitizar/normalizar
        $nombre  = trim($_POST['nombre_apellido'] ?? '');
        $genero  = trim($_POST['genero'] ?? '');
        $edad    = (int)($_POST['edad'] ?? 0);
        $estado  = trim($_POST['estado_civil'] ?? '');
        $padre   = trim($_POST['padre_espiritual'] ?? '');
        $iglesia = trim($_POST['iglesia'] ?? '');
        $med     = trim($_POST['medicacion'] ?? 'no');
        $medDet  = trim($_POST['medicacion_detalle'] ?? '');
        $monto   = (float)($_POST['monto_pago'] ?? 0);

        // Equipo calculado SIEMPRE en servidor
        $equipo  = Equipo::asignar($genero, $edad);

        try {
            $id = Persona::crear([
                'nombre_apellido'    => $nombre,
                'genero'             => $genero,
                'edad'               => $edad,
                'estado_civil'       => $estado,
                'padre_espiritual'   => $padre,
                'iglesia'            => $iglesia,
                'equipo'             => $equipo,
                'medicacion'         => $med,
                'medicacion_detalle' => $medDet,
                'monto_pago'         => $monto,
            ]);
            // 🔁 Volver SIEMPRE via controller del listado (MVC)
             self::redirect('/view/registro.php?ok=1');
        } catch (Throwable $e) {
             self::redirect('/view/registro.php?error=' . urlencode($e->getMessage()));
        }
    }

    public static function actualizar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::redirect('/controller/MiembrosController.php?action=index&error=method');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) self::redirect('/controller/MiembrosController.php?action=index&error=id');

        // Sanitizar/normalizar
        $nombre  = trim($_POST['nombre_apellido'] ?? '');
        $genero  = trim($_POST['genero'] ?? '');
        $edad    = (int)($_POST['edad'] ?? 0);
        $estado  = trim($_POST['estado_civil'] ?? '');
        $padre   = trim($_POST['padre_espiritual'] ?? '');
        $iglesia = trim($_POST['iglesia'] ?? '');
        $med     = trim($_POST['medicacion'] ?? 'no');
        $medDet  = trim($_POST['medicacion_detalle'] ?? '');
        $monto   = (float)($_POST['monto_pago'] ?? 0);

        // Recalcular equipo si cambian edad/género
        $equipo  = Equipo::asignar($genero, $edad);

        try {
            Persona::actualizar($id, [
                'nombre_apellido'    => $nombre,
                'genero'             => $genero,
                'edad'               => $edad,
                'estado_civil'       => $estado,
                'padre_espiritual'   => $padre,
                'iglesia'            => $iglesia,
                'equipo'             => $equipo,
                'medicacion'         => $med,
                'medicacion_detalle' => $medDet,
                'monto_pago'         => $monto,
            ]);
            self::redirect('/controller/MiembrosController.php?action=index&ok=2&id=' . $id);
        } catch (Throwable $e) {
            self::redirect('/controller/MiembrosController.php?action=index&error=' . urlencode($e->getMessage()) . '&id=' . $id);
        }
    }

    public static function eliminar(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) self::redirect('/controller/MiembrosController.php?action=index&error=id');

        try {
            Persona::eliminar($id);
            self::redirect('/controller/MiembrosController.php?action=index&ok=3');
        } catch (Throwable $e) {
            self::redirect('/controller/MiembrosController.php?action=index&error=' . urlencode($e->getMessage()));
        }
    }

    private static function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}

// Mini-router
if (php_sapi_name() !== 'cli') {
    $action = $_GET['action'] ?? '';
    if ($action === 'crear')      RegistroController::crear();
    if ($action === 'actualizar') RegistroController::actualizar();
    if ($action === 'eliminar')   RegistroController::eliminar();
}
