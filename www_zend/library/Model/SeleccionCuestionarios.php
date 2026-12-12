<?php

/** Bases internas del observatorio. Nunca enviar los IDs al navegador. */
class Model_SeleccionCuestionarios
{
    const CORTE_UTC = 1381017600; // 2013-10-06 00:00:00 UTC

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db === null ? Zend_Db_Table::getDefaultAdapter() : $db;
    }

    /** El modo se aplica al historial completo antes de filtrar por fechas. */
    public function seleccionar($modo = 'primero')
    {
        if (!in_array($modo, array('primero', 'ultimo', 'todos'), true)) {
            throw new InvalidArgumentException('Modo de participación desconocido');
        }

        $bases = array('participacion' => array(), 'abandono' => array(),
            'ambiental' => array(), 'motivos' => array(), 'total' => 0);
        $seleccion = array();
        $despues = 0;
        do {
            $filas = $this->lote($despues);
            $cantidad = 0;
            $fila = $filas->fetch();
            while ($fila) {
                $c = $fila;
                $id = (int) $c['id'];
                $motivo = $this->leerRecorrido($filas, $fila);
                $cantidad++;
                $despues = $id;
                $bases['total']++;
                if (!isset($bases['motivos'][$motivo])) {
                    $bases['motivos'][$motivo] = 0;
                }
                $bases['motivos'][$motivo]++;
                if (in_array($motivo, array('anterior', 'rol', 'vacio'), true)) {
                    continue;
                }
                $bases['participacion'][] = $id;
                if ($c['estado'] === 'comenzado') {
                    $bases['abandono'][] = $id;
                }
                if ($motivo !== 'valido') {
                    continue;
                }

                // Orden ascendente de ID resuelve fechas iguales incluso entre lotes.
                $clave = $modo === 'todos' ? $id : $c['usuario'];
                if (!isset($seleccion[$clave])
                    || ($modo === 'primero' && $c['fecha'] < $seleccion[$clave]['fecha'])
                    || ($modo === 'ultimo' && $c['fecha'] >= $seleccion[$clave]['fecha'])) {
                    $seleccion[$clave] = array('fecha' => $c['fecha'], 'id' => $id);
                }
            }
        } while ($cantidad === 500);

        foreach ($seleccion as $elegido) {
            $bases['ambiental'][] = $elegido['id'];
        }
        return $bases;
    }

    private function lote($despues)
    {
        // Limitar cuestionarios antes del JOIN para no partir un recorrido.
        $sql = "SELECT c.id, c.fecha, c.usuario, c.estado, u.rol_usuario AS rol,
                       r.tbl_indicador_id_indicador AS pregunta,
                       a.tbl_indicador_id_indicador AS origen,
                       a.tbl_indicador_id_indicador_siguiente AS siguiente
                FROM (SELECT id_cuestionario AS id, UNIX_TIMESTAMP(fecha_cuestionario) AS fecha,
                             tbl_usuario_id_usuario AS usuario, estatus_cuestionario AS estado
                      FROM tbl_cuestionario WHERE id_cuestionario > $despues
                      ORDER BY id_cuestionario LIMIT 500) c
                LEFT JOIN tbl_usuario u ON u.id_usuario = c.usuario
                LEFT JOIN tbl_cuestionario_has_tbl_alternativa r
                  ON r.tbl_cuestionario_id_cuestionario = c.id
                LEFT JOIN tbl_alternativa a
                  ON a.id_alternativa = r.tbl_alternativa_id_alternativa
                ORDER BY c.id";
        return $this->db->query($sql);
    }

    /** Deja la primera fila del próximo cuestionario lista para procesar. */
    private function leerRecorrido($filas, &$fila)
    {
        $c = $fila;
        $id = (int) $c['id'];
        $ruta = array();
        $duplicada = false;
        do {
            if ($fila['pregunta'] !== null) {
                $pregunta = (int) $fila['pregunta'];
                if (isset($ruta[$pregunta])) {
                    $duplicada = true;
                }
                $ruta[$pregunta] = $pregunta === (int) $fila['origen']
                    ? (int) $fila['siguiente'] : -1;
            }
            $fila = $filas->fetch();
        } while ($fila && (int) $fila['id'] === $id);

        return $this->clasificar($c, $ruta, $duplicada);
    }

    private function clasificar($c, $ruta, $duplicada)
    {
        if ($c['fecha'] < self::CORTE_UTC) {
            return 'anterior';
        }
        if ($c['rol'] !== 'encuestado') {
            return 'rol';
        }
        if (!$ruta) {
            return 'vacio';
        }
        if ($duplicada) {
            return 'duplicado';
        }
        // La marca de activo del catálogo también incluye preguntas antiguas.
        static $vigentes = array(1,2,3,4,5,6,7,8,10,14,16,22,23,24,25,30,34,35,
            36,37,38,40,41,42,43,44,45,47,50,51,52,53,57,61);
        if (array_diff(array_keys($ruta), $vigentes)) {
            return 'pregunta_antigua';
        }
        $pregunta = 7;
        $visitadas = array();
        while (isset($ruta[$pregunta])) {
            $destino = $ruta[$pregunta];
            unset($ruta[$pregunta]);
            $visitadas[$pregunta] = true;
            if ($destino === -1) {
                return 'alternativa_invalida';
            }
            // El catálogo aún enlaza 61 con la antigua pregunta 62.
            if ($pregunta === 61) {
                if ($ruta) {
                    return 'fuera_de_ruta';
                }
                return $c['estado'] === 'terminado' ? 'valido' : 'incompleto';
            }
            if (isset($visitadas[$destino]) || !in_array($destino, $vigentes, true)) {
                return 'enlace_invalido';
            }
            $pregunta = $destino;
        }
        return $ruta ? 'fuera_de_ruta' : 'incompleto';
    }
}
