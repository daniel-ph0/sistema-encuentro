<?php
// backup.php
// Script para respaldar la base de datos y los CSV de exports cada vez que se ejecute

date_default_timezone_set('America/Mexico_City');

// Carpetas base
$base = __DIR__ . '/storage';
$dataDir = $base . '/data';
$exportsDir = $base . '/exports';
$backupDir = $base . '/backups';

// Crear carpeta de backups si no existe
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

// Nombre con fecha y hora
$timestamp = date('Y-m-d_H-i-s');

// 1) Copiar base de datos SQLite
$dbFile = $dataDir . '/sistema_registro.sqlite';
if (file_exists($dbFile)) {
    $destDb = $backupDir . "/db_backup_{$timestamp}.sqlite";
    copy($dbFile, $destDb);
    echo "✔ Base de datos respaldada en: $destDb\n";
} else {
    echo "⚠ No se encontró la base de datos en $dbFile\n";
}

// 2) Copiar CSV/PDF de exports
if (is_dir($exportsDir)) {
    $destExport = $backupDir . "/exports_{$timestamp}";
    mkdir($destExport, 0777, true);

    foreach (glob($exportsDir . '/*.*') as $file) {
        $dest = $destExport . '/' . basename($file);
        copy($file, $dest);
    }
    echo "✔ Archivos de exports copiados en: $destExport\n";
} else {
    echo "⚠ No existe la carpeta de exports en $exportsDir\n";
}

echo "Respaldo finalizado: " . date('Y-m-d H:i:s') . "\n";
