<?php
declare(strict_types=1);

// model/Persona.php
require_once __DIR__ . '/Conexion.php';

class Persona
{
    /** ======================== CRUD ======================== */

    public static function crear(array $data): int
    {
        $pdo = Conexion::pdo();
        [, $params] = self::normalizar($data);

        $sql = "INSERT INTO miembros
                (nombre_apellido, genero, edad, estado_civil, padre_espiritual, iglesia, equipo, medicacion, medicacion_detalle, monto_pago)
                VALUES (:nombre_apellido, :genero, :edad, :estado_civil, :padre_espiritual, :iglesia, :equipo, :medicacion, :medicacion_detalle, :monto_pago)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $data): bool
    {
        $pdo = Conexion::pdo();
        [, $params] = self::normalizar($data, false);
        $params[':id'] = $id;

        $sql = "UPDATE miembros SET
                    nombre_apellido = :nombre_apellido,
                    genero = :genero,
                    edad = :edad,
                    estado_civil = :estado_civil,
                    padre_espiritual = :padre_espiritual,
                    iglesia = :iglesia,
                    equipo = :equipo,
                    medicacion = :medicacion,
                    medicacion_detalle = :medicacion_detalle,
                    monto_pago = :monto_pago
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function eliminar(int $id): bool
    {
        $pdo = Conexion::pdo();
        $stmt = $pdo->prepare("DELETE FROM miembros WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function obtenerPorId(int $id): ?array
    {
        $pdo = Conexion::pdo();
        $stmt = $pdo->prepare("SELECT * FROM miembros WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** ==================== LISTADO/FILTROS ==================== */

    public static function listar(
        array $filtros = [],
        int $limit = 50,
        int $offset = 0,
        string $orderBy = 'nombre_apellido',
        string $dir = 'ASC'
    ): array {
        $pdo = Conexion::pdo();

        $wh = [];
        $params = [];

        if (!empty($filtros['genero']) && in_array($filtros['genero'], ['hombre','mujer'], true)) {
            $wh[] = 'genero = :genero';
            $params[':genero'] = $filtros['genero'];
        }
        if (!empty($filtros['equipo'])) {
            $wh[] = 'equipo = :equipo';
            $params[':equipo'] = $filtros['equipo'];
        }
        if (!empty($filtros['iglesia'])) {
            $wh[] = 'iglesia = :iglesia';
            $params[':iglesia'] = $filtros['iglesia'];
        }
        if (!empty($filtros['search'])) {
            $wh[] = '(nombre_apellido LIKE :q OR padre_espiritual LIKE :q)';
            $params[':q'] = '%' . $filtros['search'] . '%';
        }
        if (isset($filtros['edad_min'])) {
            $wh[] = 'edad >= :emin';
            $params[':emin'] = (int)$filtros['edad_min'];
        }
        if (isset($filtros['edad_max'])) {
            $wh[] = 'edad <= :emax';
            $params[':emax'] = (int)$filtros['edad_max'];
        }

        $validSort = ['id','nombre_apellido','genero','edad','estado_civil','iglesia','equipo','monto_pago'];
        if (!in_array($orderBy, $validSort, true)) $orderBy = 'nombre_apellido';
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $sql = "SELECT id, nombre_apellido, genero, edad, estado_civil, padre_espiritual, iglesia, equipo, medicacion, medicacion_detalle, monto_pago
                FROM miembros";
        if ($wh) $sql .= ' WHERE ' . implode(' AND ', $wh);
        $sql .= " ORDER BY {$orderBy} {$dir} LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function contar(array $filtros = []): int
    {
        $pdo = Conexion::pdo();
        $wh = [];
        $params = [];

        if (!empty($filtros['genero']) && in_array($filtros['genero'], ['hombre','mujer'], true)) {
            $wh[] = 'genero = :genero';
            $params[':genero'] = $filtros['genero'];
        }
        if (!empty($filtros['equipo'])) {
            $wh[] = 'equipo = :equipo';
            $params[':equipo'] = $filtros['equipo'];
        }
        if (!empty($filtros['iglesia'])) {
            $wh[] = 'iglesia = :iglesia';
            $params[':iglesia'] = $filtros['iglesia'];
        }
        if (!empty($filtros['search'])) {
            $wh[] = '(nombre_apellido LIKE :q OR padre_espiritual LIKE :q)';
            $params[':q'] = '%' . $filtros['search'] . '%';
        }

        $sql = "SELECT COUNT(*) AS n FROM miembros";
        if ($wh) $sql .= ' WHERE ' . implode(' AND ', $wh);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    /** ====================== ESTADÍSTICAS ====================== */

    public static function conteoPorEquipo(?string $genero = null): array
    {
        $pdo = Conexion::pdo();
        $sql = "SELECT COALESCE(equipo,'Sin equipo') AS equipo, COUNT(*) AS total
                FROM miembros";
        $params = [];
        if ($genero && in_array($genero, ['hombre','mujer'], true)) {
            $sql .= " WHERE genero = :genero";
            $params[':genero'] = $genero;
        }
        $sql .= " GROUP BY COALESCE(equipo,'Sin equipo') ORDER BY total DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function promedioEdadPorEquipo(?string $genero = null): array
    {
        $pdo = Conexion::pdo();
        $sql = "SELECT COALESCE(equipo,'Sin equipo') AS equipo, AVG(edad) AS promedio
                FROM miembros";
        $params = [];
        if ($genero && in_array($genero, ['hombre','mujer'], true)) {
            $sql .= " WHERE genero = :genero";
            $params[':genero'] = $genero;
        }
        $sql .= " GROUP BY COALESCE(equipo,'Sin equipo') ORDER BY equipo";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) $r['promedio'] = $r['promedio'] !== null ? round((float)$r['promedio'], 2) : null;
        return $rows;
    }

    public static function totalesPago(?string $genero = null, ?string $equipo = null): float
    {
        $pdo = Conexion::pdo();
        $sql = "SELECT SUM(monto_pago) FROM miembros";
        $wh = [];
        $params = [];

        if ($genero && in_array($genero, ['hombre','mujer'], true)) {
            $wh[] = "genero = :genero";
            $params[':genero'] = $genero;
        }
        if ($equipo) {
            $wh[] = "equipo = :equipo";
            $params[':equipo'] = $equipo;
        }
        if ($wh) $sql .= ' WHERE ' . implode(' AND ', $wh);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (float)($stmt->fetchColumn() ?: 0.0);
    }

    /** ==================== OPERACIONES LOTE ==================== */

    public static function actualizarEquipoLote(array $movimientos): int
    {
        if (empty($movimientos)) return 0;

        $pdo = Conexion::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE miembros SET equipo = :equipo WHERE id = :id");
            $aplicados = 0;
            foreach ($movimientos as $m) {
                if (!isset($m['id'])) continue;
                $stmt->execute([
                    ':equipo' => $m['equipo'] ?? null,
                    ':id'     => (int)$m['id']
                ]);
                $aplicados += $stmt->rowCount();
            }
            $pdo->commit();
            return $aplicados;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** ====================== VALIDACIONES ====================== */

    private static function normalizar(array $data, bool $paraInsert = true): array
    {
        $nombre  = trim($data['nombre_apellido'] ?? '');
        $genero  = trim($data['genero'] ?? '');
        $edad    = (int)($data['edad'] ?? 0);
        $ecivil  = trim($data['estado_civil'] ?? '');
        $padre   = trim($data['padre_espiritual'] ?? '');
        $iglesia = trim($data['iglesia'] ?? '');
        $equipo  = trim($data['equipo'] ?? '');
        $med     = trim($data['medicacion'] ?? 'no');
        $mdet    = trim($data['medicacion_detalle'] ?? '');
        $monto   = (float)($data['monto_pago'] ?? 0);

        if ($nombre === '')                               throw new InvalidArgumentException('Nombre requerido');
        if (!in_array($genero, ['hombre','mujer'], true)) throw new InvalidArgumentException('Género inválido');
        if ($edad < 0 || $edad > 120)                    throw new InvalidArgumentException('Edad inválida');

        $validEC = ['soltero/a','casado/a','viudo/a','unión libre'];
        if (!in_array($ecivil, $validEC, true))          throw new InvalidArgumentException('Estado civil inválido');

        // ✅ Validar iglesia contra la tabla `iglesias`
        if ($iglesia === '') {
            throw new InvalidArgumentException('Iglesia requerida');
        }
        $pdo = Conexion::pdo();
        $stmt = $pdo->prepare("SELECT 1 FROM iglesias WHERE nombre = :n LIMIT 1");
        $stmt->execute([':n' => $iglesia]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Iglesia inválida');
        }

        // Normaliza "si" -> "sí"
        $med = strtolower($med);
        if ($med === 'si') $med = 'sí';
        if (!in_array($med, ['sí','no'], true))          throw new InvalidArgumentException('Medicacion inválida');

        if ($monto < 0)                                   throw new InvalidArgumentException('Monto de pago inválido');

        // ⚠️ Blindaje MVC: el controlador debe calcular el equipo y enviarlo.
        if ($equipo === '') {
            throw new InvalidArgumentException('Equipo ausente (debe asignarse en el controlador con Equipo::asignar).');
        }

        $params = [
            ':nombre_apellido'    => $nombre,
            ':genero'             => $genero,
            ':edad'               => $edad,
            ':estado_civil'       => $ecivil,
            ':padre_espiritual'   => ($padre !== '' ? $padre : null),
            ':iglesia'            => $iglesia,
            ':equipo'             => $equipo, // ya calculado
            ':medicacion'         => $med,
            ':medicacion_detalle' => ($mdet !== '' ? $mdet : null),
            ':monto_pago'         => $monto,
        ];

        return [array_keys($params), $params];
    }
}
