<?php
// controller/IglesiaController.php
require_once __DIR__ . '/../model/Conexion.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        crearIglesia();
        break;
    case 'update':
        actualizarIglesia();
        break;
    case 'delete':
        eliminarIglesia();
        break;
    default:
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Acción no válida']);
        break;
}

function getPdo() {
    return Conexion::pdo();
}

function crearIglesia() {
    header('Content-Type: application/json');
    $nombre = trim($_POST['nombre'] ?? '');

    if ($nombre === '') {
        echo json_encode(['ok' => false, 'error' => 'Nombre vacío']);
        return;
    }

    $pdo = getPdo();
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO iglesias (nombre) VALUES (:nombre)");
    $stmt->execute([':nombre' => $nombre]);

    // obtener id (si ya existía, lo buscamos)
    $stmtId = $pdo->prepare("SELECT id, nombre FROM iglesias WHERE nombre = :nombre");
    $stmtId->execute([':nombre' => $nombre]);
    $row = $stmtId->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'iglesia' => $row
    ]);
}

function actualizarIglesia() {
    header('Content-Type: application/json');
    $nombre = trim($_POST['nombre'] ?? '');
    $nuevo  = trim($_POST['nuevo'] ?? '');

    if ($nombre === '' || $nuevo === '') {
        echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
        return;
    }

    $pdo = getPdo();
    $pdo->beginTransaction();
    try {
        // actualizar nombre en tabla iglesias
        $stmt = $pdo->prepare("UPDATE iglesias SET nombre = :nuevo WHERE nombre = :nombre");
        $stmt->execute([':nuevo' => $nuevo, ':nombre' => $nombre]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'error' => 'La iglesia no existe']);
            return;
        }

        // actualizar también en miembros para mantener consistencia
        $stmt2 = $pdo->prepare("UPDATE miembros SET iglesia = :nuevo WHERE iglesia = :nombre");
        $stmt2->execute([':nuevo' => $nuevo, ':nombre' => $nombre]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'nombreNuevo' => $nuevo]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'error' => 'Error al actualizar']);
    }
}

function eliminarIglesia() {
    header('Content-Type: application/json');
    $nombre = trim($_POST['nombre'] ?? '');

    if ($nombre === '') {
        echo json_encode(['ok' => false, 'error' => 'Nombre vacío']);
        return;
    }

    $pdo = getPdo();

    // Verificar si hay miembros usando esa iglesia
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM miembros WHERE iglesia = :nombre");
    $stmt->execute([':nombre' => $nombre]);
    $c = (int)$stmt->fetchColumn();

    if ($c > 0) {
        echo json_encode([
            'ok' => false,
            'error' => "No se puede eliminar. Hay $c miembro(s) asignado(s) a esa iglesia."
        ]);
        return;
    }

    $stmtDel = $pdo->prepare("DELETE FROM iglesias WHERE nombre = :nombre");
    $stmtDel->execute([':nombre' => $nombre]);

    if ($stmtDel->rowCount() === 0) {
        echo json_encode(['ok' => false, 'error' => 'La iglesia no existe.']);
        return;
    }

    echo json_encode(['ok' => true]);
}
