<?php
// public/index.php
// Router sencillo y seguro para /view, /controller y /assets

declare(strict_types=1);

// -------- Utilidades --------
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$path = preg_replace('#/+#', '/', $path);
$pathLower = strtolower($path);

function within_base(string $file, string $baseDir): bool {
  $real = realpath($file);
  $base = realpath($baseDir);
  return $real && $base && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real);
}
function serve_file(string $file): void {
  readfile($file);
  exit;
}

// -------- Pequeños atajos/“parachoques” --------

// Evita 404 de favicon en consola
if ($pathLower === '/favicon.ico') {
  $ico = __DIR__ . '/favicon.ico';
  if (is_file($ico)) { header('Content-Type: image/x-icon'); serve_file($ico); }
  http_response_code(204); // sin contenido
  exit;
}

// Cualquier intento antiguo hacia /public/... -> redirige a la home
if ($pathLower === '/public' || $pathLower === '/public/' ||
    str_ends_with($pathLower, '/public') || str_ends_with($pathLower, '/public/')) {
  header('Location: /view/ver_registros.php', true, 302);
  exit;
}

// -------- Rutas --------

// 1) Home -> ver_registros por defecto
if ($pathLower === '/' || $pathLower === '/index.php') {
  require __DIR__ . '/../view/ver_registros.php';
  exit;
}

// 2) Vistas: /view/...

if (str_starts_with($pathLower, '/view/')) {
  $requested = __DIR__ . '/../' . ltrim($path, '/');   // OK: usa $path
  $base      = __DIR__ . '/../view';                   // ← FALTABA LA BARRA
  if (within_base($requested, $base)) { require $requested; exit; }
  http_response_code(404); echo 'Vista no encontrada'; exit;
}


// 3) Controladores: /controller/...
if (str_starts_with($pathLower, '/controller/')) {
  $requested = __DIR__ . '/../' . ltrim($path, '/');
  $base      = __DIR__ . '/../controller';
  if (within_base($requested, $base)) { require $requested; exit; }
  http_response_code(404); echo 'Controlador no encontrado'; exit;
}

// 4) Assets estáticos: /assets/... (dentro de /public)
if (str_starts_with($pathLower, '/assets/')) {
  $requested = __DIR__ . $path;       // /public/assets/...
  $base      = __DIR__ . '/assets';
  if (within_base($requested, $base)) {
    $ext = strtolower(pathinfo($requested, PATHINFO_EXTENSION));
    $types = [
      'css'=>'text/css; charset=utf-8',
      'js'=>'application/javascript; charset=utf-8',
      'png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg',
      'gif'=>'image/gif','svg'=>'image/svg+xml','ico'=>'image/x-icon','webp'=>'image/webp'
    ];
    if (isset($types[$ext])) header('Content-Type: '.$types[$ext]);
    serve_file($requested);
  }
  http_response_code(404); echo 'Recurso no encontrado'; exit;
}

// 5) 404 por defecto
http_response_code(404);
echo '404';
