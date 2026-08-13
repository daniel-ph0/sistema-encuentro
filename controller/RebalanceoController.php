<?php
// controller/RebalanceoController.php
declare(strict_types=1);

require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../model/Persona.php';

class RebalanceoController
{
    private const EQUIPOS_VALIDOS = [
        'Equipo Azul','Equipo Verde','Equipo Rojo',
        'Equipo Blanco','Equipo Rosa','Equipo Amarillo'
    ];

    public static function preview(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            self::json(['status'=>'error','message'=>'Solo GET'], 405);
        }

        try {
            $respH = self::planPorGenero('hombre');
            $respM = self::planPorGenero('mujer');

            self::json([
                'status'  => 'ok',
                'resumen' => [
                    'hombre' => [
                        'movimientos'        => count($respH['movimientos']),
                        'distribucion_final' => $respH['conteo_final'],
                    ],
                    'mujer'  => [
                        'movimientos'        => count($respM['movimientos']),
                        'distribucion_final' => $respM['conteo_final'],
                    ],
                ],
                'planes' => ['hombre'=>$respH, 'mujer'=>$respM],
            ]);
        } catch (Throwable $e) {
            self::json(['status'=>'error','message'=>$e->getMessage()], 500);
        }
    }

    /** POST JSON { movimientos:[{id, equipo_destino}, ...] } */
    public static function apply(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::json(['status'=>'error','message'=>'Solo POST'], 405);
        }

        $payload = file_get_contents('php://input') ?: '';
        $data = json_decode($payload, true);

        if (!is_array($data) || !isset($data['movimientos']) || !is_array($data['movimientos'])) {
            self::json(['status'=>'error','message'=>'Payload inválido'], 400);
        }

        try {
            // Filtra y normaliza
            $movs = [];
            $descartados = 0;
            foreach ($data['movimientos'] as $m) {
                $id = (int)($m['id'] ?? 0);
                $eq = $m['equipo_destino'] ?? null;
                if ($id <= 0 || !in_array($eq, self::EQUIPOS_VALIDOS, true)) {
                    $descartados++;
                    continue;
                }
                $movs[] = ['id'=>$id, 'equipo'=>$eq];
            }

            $aplicados = Persona::actualizarEquipoLote($movs);
            $fallidos  = $descartados + max(0, count($movs) - $aplicados);

            // Resumen final (después de aplicar)
            $map = function(array $rows): array {
                $out = [];
                foreach ($rows as $r) $out[$r['equipo']] = (int)$r['total'];
                return $out;
            };

            $resH = $map(Persona::conteoPorEquipo('hombre'));
            $resM = $map(Persona::conteoPorEquipo('mujer'));

            self::json([
                'status'    => 'ok',
                'aplicados' => $aplicados,
                'fallidos'  => $fallidos,
                'resumen'   => ['hombre'=>$resH, 'mujer'=>$resM],
            ]);
        } catch (Throwable $e) {
            self::json(['status'=>'error','message'=>$e->getMessage()], 500);
        }
    }

    /* ================= Núcleo del algoritmo ================= */
    private static function planPorGenero(string $genero): array
    {
        [$t0, $t1, $t2] = self::equiposGenero($genero); // joven, medio, mayor
        $all = Persona::listar(['genero'=>$genero], 100000, 0, 'edad', 'ASC');

        $b0 = []; $b1 = []; $b2 = [];
        foreach ($all as $p) {
            $eq = $p['equipo'] ?? '';
            if     ($eq === $t0) $b0[] = $p;
            elseif ($eq === $t1) $b1[] = $p;
            elseif ($eq === $t2) $b2[] = $p;
        }

        $conteoIni = [$t0=>count($b0), $t1=>count($b1), $t2=>count($b2)];
        $tot   = $conteoIni[$t0] + $conteoIni[$t1] + $conteoIni[$t2];
        $base  = intdiv($tot, 3);
        $resto = $tot % 3;
        $targets = [$t0=>$base, $t1=>$base, $t2=>$base];

        $ordenGrandes = [
            ['team'=>$t0,'n'=>$conteoIni[$t0]],
            ['team'=>$t1,'n'=>$conteoIni[$t1]],
            ['team'=>$t2,'n'=>$conteoIni[$t2]],
        ];
        usort($ordenGrandes, fn($a,$b)=>$b['n']<=>$a['n']);
        for($i=0;$i<$resto;$i++) $targets[$ordenGrandes[$i]['team']]++;

        $diff = [
            $t0 => $conteoIni[$t0]-$targets[$t0],
            $t1 => $conteoIni[$t1]-$targets[$t1],
            $t2 => $conteoIni[$t2]-$targets[$t2],
        ];

        $movs = [];
        $mover = function(int $k,int $fromIdx,int $toIdx) use (&$b0,&$b1,&$b2,&$diff,&$movs,$t0,$t1,$t2){
            if ($k<=0 || $fromIdx===$toIdx) return;
            $refs = [
                0=>['team'=>$t0,'list'=>&$b0],
                1=>['team'=>$t1,'list'=>&$b1],
                2=>['team'=>$t2,'list'=>&$b2],
            ];
            $src=&$refs[$fromIdx]['list']; $dst=&$refs[$toIdx]['list'];
            $srcT=$refs[$fromIdx]['team']; $dstT=$refs[$toIdx]['team'];
            $k = min($k, count($src)); if ($k<=0) return;

            // joven->mayor: saca los más viejos; mayor->joven: saca los más jóvenes
            $picked = ($fromIdx < $toIdx) ? array_splice($src, -$k) : array_splice($src, 0, $k);

            foreach ($picked as $p) {
                $dst[] = $p;
                $movs[] = [
                    'id'             => (int)$p['id'],
                    'nombre'         => $p['nombre_apellido'],
                    'edad'           => (int)$p['edad'],
                    'genero'         => $p['genero'],
                    'equipo_origen'  => $srcT,
                    'equipo_destino' => $dstT,
                ];
            }
            $diff[$srcT]-=count($picked); $diff[$dstT]+=count($picked);
        };

        $cambio = true;
        while ($cambio) {
            $cambio=false;
            $k=min(max($diff[$t0],0),max(-$diff[$t1],0)); if($k>0){$mover($k,0,1);$cambio=true;}
            $k=min(max($diff[$t1],0),max(-$diff[$t0],0)); if($k>0){$mover($k,1,0);$cambio=true;}
            $k=min(max($diff[$t1],0),max(-$diff[$t2],0)); if($k>0){$mover($k,1,2);$cambio=true;}
            $k=min(max($diff[$t2],0),max(-$diff[$t1],0)); if($k>0){$mover($k,2,1);$cambio=true;}
        }

        // cascada 0<->2 vía 1
        $k=min(max($diff[$t0],0),max(-$diff[$t2],0)); if($k>0){$mover($k,0,1); $k2=min($k,max($diff[$t1],0),max(-$diff[$t2],0)); if($k2>0)$mover($k2,1,2);}
        $k=min(max($diff[$t2],0),max(-$diff[$t0],0)); if($k>0){$mover($k,2,1); $k2=min($k,max($diff[$t1],0),max(-$diff[$t0],0)); if($k2>0)$mover($k2,1,0);}

        $conteoFin = [$t0=>count($b0), $t1=>count($b1), $t2=>count($b2)];

        return [
            'objetivos'      => $targets,
            'conteo_inicial' => $conteoIni,
            'conteo_final'   => $conteoFin,
            'movimientos'    => $movs,
        ];
    }

    private static function equiposGenero(string $genero): array
    {
        $g = strtolower(trim($genero));
        if ($g==='hombre') return ['Equipo Azul','Equipo Verde','Equipo Rojo'];
        if ($g==='mujer')  return ['Equipo Blanco','Equipo Rosa','Equipo Amarillo'];
        throw new InvalidArgumentException('Género no soportado');
    }

    private static function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (php_sapi_name() !== 'cli') {
    $action = $_GET['action'] ?? '';
    if ($action === 'preview') RebalanceoController::preview();
    elseif ($action === 'apply')   RebalanceoController::apply();
}
