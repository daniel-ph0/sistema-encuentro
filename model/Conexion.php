<?php
/**
 * Clase de conexión PDO con SQLite
 * La base de datos se guarda en storage/data/sistema_registro.sqlite
 * Si no existe, se crea automáticamente con las tablas necesarias
 */
class Conexion {
    private static $pdo = null;

    public static function pdo() {
        if (self::$pdo === null) {
            // Ruta de la base de datos
            $dbPath = __DIR__ . '/../storage/data/sistema_registro.sqlite';
            $dir = dirname($dbPath);

            // Crear carpeta si no existe
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            // Conexión SQLite
            $dsn = 'sqlite:' . $dbPath;
            self::$pdo = new PDO($dsn);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->exec('PRAGMA foreign_keys = ON;');

            // ⚡ Verificar si existe la tabla 'miembros'
            $result = self::$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='miembros'");
            if ($result->fetch() === false) {
                // Crear la tabla si no existe (ya SIN CHECK de iglesias fijas)
                $schema = "
                CREATE TABLE IF NOT EXISTS miembros (
                    id INTEGER PRIMARY KEY,
                    nombre_apellido TEXT NOT NULL,
                    genero TEXT NOT NULL CHECK (genero IN ('hombre','mujer')),
                    edad INTEGER NOT NULL CHECK (edad BETWEEN 0 AND 120),
                    estado_civil TEXT NOT NULL CHECK (estado_civil IN ('soltero/a','casado/a','viudo/a','unión libre')),
                    padre_espiritual TEXT,
                    iglesia TEXT NOT NULL,
                    equipo TEXT,
                    medicacion TEXT NOT NULL DEFAULT 'no' CHECK (medicacion IN ('sí','no')),
                    medicacion_detalle TEXT,
                    monto_pago NUMERIC NOT NULL DEFAULT 0.00 CHECK (monto_pago >= 0)
                );
                CREATE INDEX IF NOT EXISTS idx_miembros_equipo   ON miembros(equipo);
                CREATE INDEX IF NOT EXISTS idx_miembros_genero   ON miembros(genero);
                CREATE INDEX IF NOT EXISTS idx_miembros_edad     ON miembros(edad);
                CREATE INDEX IF NOT EXISTS idx_miembros_iglesia  ON miembros(iglesia);

                -- Tabla dinámica de iglesias
                CREATE TABLE IF NOT EXISTS iglesias (
                    id INTEGER PRIMARY KEY,
                    nombre TEXT NOT NULL UNIQUE
                );
                ";
                self::$pdo->exec($schema);

                // Insertar las iglesias iniciales si no están
                $initial = [
                    '1ra IAFCJ','2da IAFCJ','3ra IAFCJ','4ta IAFCJ','5ta IAFCJ',
                    'Misión de la Región 200','Misión Pedregal','Misión Cuna Maya'
                ];
                $stmt = self::$pdo->prepare("INSERT OR IGNORE INTO iglesias (nombre) VALUES (:nombre)");
                foreach ($initial as $nombre) {
                    $stmt->execute([':nombre' => $nombre]);
                }
            }
        }
        return self::$pdo;
    }
}
