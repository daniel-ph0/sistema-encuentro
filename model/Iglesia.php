<?php
// model/Iglesia.php
require_once __DIR__ . '/Conexion.php';

class Iglesia {

    public static function listar(): array {
        $pdo = Conexion::pdo();
        $stmt = $pdo->query("SELECT id, nombre FROM iglesias ORDER BY nombre");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function crearSiNoExiste(string $nombre): array {
        $nombre = trim($nombre);
        if ($nombre === '') {
            throw new InvalidArgumentException("El nombre no puede estar vacío.");
        }

        $pdo = Conexion::pdo();
        $pdo->beginTransaction();
        try {
            // Insertar si no existe
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO iglesias (nombre) VALUES (:nombre)");
            $stmt->execute([':nombre' => $nombre]);

            // Recuperar el registro (nuevo o existente)
            $stmt2 = $pdo->prepare("SELECT id, nombre FROM iglesias WHERE nombre = :nombre LIMIT 1");
            $stmt2->execute([':nombre' => $nombre]);
            $row = $stmt2->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException("No se pudo crear/recuperar la iglesia.");
            }

            $pdo->commit();
            return $row;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
