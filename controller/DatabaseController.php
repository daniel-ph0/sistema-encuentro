<?php
// controller/DatabaseController.php
declare(strict_types=1);

class DatabaseController
{
    /** Ruta absoluta del archivo SQLite */
    private static function dbPath(): string
    {
        // /controller/..../storage/data/sistema_registro.sqlite
        return __DIR__ . '/../storage/data/sistema_registro.sqlite';
    }

    /** Descargar la base de datos */
    public static function download(): void
    {
        $dbPath = self::dbPath();

        if (!is_file($dbPath)) {
            self::redirect('/view/ver_registros.php?error=nodb');
        }

        $filename = 'sistema_registro_' . date('Ymd_His') . '.sqlite';

        // Limpia buffers por si acaso
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($dbPath));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Expires: 0');

        readfile($dbPath);
        exit;
    }

    /** Importar una base de datos subida (reemplaza la actual) */
    public static function import(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::redirect('/view/ver_registros.php?error=method');
        }

        if (empty($_FILES['db_file']) || ($_FILES['db_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            self::redirect('/view/ver_registros.php?error=upload');
        }

        $file     = $_FILES['db_file'];
        $tmpPath  = $file['tmp_name'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Aceptamos solo .sqlite o .db
        if (!in_array($ext, ['sqlite', 'db'], true)) {
            self::redirect('/view/ver_registros.php?error=ext');
        }

        $dbPath = self::dbPath();
        $dir    = dirname($dbPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        // Hacer respaldo si ya existe
        if (is_file($dbPath)) {
            $backup = $dir . '/backup_' . date('Ymd_His') . '.sqlite';
            @copy($dbPath, $backup);
        }

        // Reemplazar BD
        if (!move_uploaded_file($tmpPath, $dbPath)) {
            self::redirect('/view/ver_registros.php?error=move');
        }

        @chmod($dbPath, 0666);

        self::redirect('/view/ver_registros.php?ok=db_import');
    }

    private static function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}

// Mini-router
if (php_sapi_name() !== 'cli') {
    $action = $_GET['action'] ?? 'download';

    if ($action === 'download') {
        DatabaseController::download();
    } elseif ($action === 'import') {
        DatabaseController::import();
    } else {
        // acción desconocida -> volver al listado
        DatabaseController::redirect('/view/ver_registros.php?error=action');
    }
}
