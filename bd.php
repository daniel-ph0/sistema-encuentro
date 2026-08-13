<?php
// db.php
// Compatibilidad: redirige a Conexion.php con PDO/SQLite

require_once __DIR__ . '/Model/Conexion.php';

// Obtenemos conexión PDO
$pdo = Conexion::pdo();
