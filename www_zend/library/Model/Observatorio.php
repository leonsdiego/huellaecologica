<?php

class Model_Observatorio
{
    const MINIMO = 10;
    const FALTA = 'Sin información';

    private $db;
    private $opciones = array();
    private $dimensiones = array(
        'anio' => 'Año de inicio', 'movilidad' => 'Transporte principal',
        'reciclaje' => 'Reciclaje', 'dieta' => 'Dieta', 'aire' => 'Aire acondicionado',
        'vivienda' => 'Vivienda', 'hogar' => 'Personas en el hogar', 'estado' => 'Estado',
        'edad' => 'Edad al responder', 'sexo' => 'Sexo', 'educacion' => 'Educación'
    );

    public function __construct($db = null)
    {
        $this->db = $db === null ? Zend_Db_Table::getDefaultAdapter() : $db;
    }

    private function catalogo()
    {
        $this->opciones = array(
            'participacion' => array('primero'=>'Primero por cuenta', 'ultimo'=>'Último por cuenta', 'todos'=>'Todos los válidos'),
            'agrupar' => $this->dimensiones,
            'estado' => array(), 'sexo' => array('Mujer'=>'Mujer', 'Hombre'=>'Hombre'),
            'edad' => array('menor'=>'Menos de 18', '18'=>'18–24', '25'=>'25–34', '35'=>'35–44',
                '45'=>'45–54', '55'=>'55–64', '65'=>'65 o más'),
            'educacion' => array(), 'vivienda'=>array(),
            'hogar'=>array(1=>'1', 2=>'2', 3=>'3', 4=>'4', 5=>'5', 6=>'6', 7=>'7 o más'),
            'dieta'=>array(), 'movilidad'=>array(), 'aire'=>array(), 'reciclaje'=>array()
        );
        foreach (array('estado'=>'estado','educacion'=>'instruccion') as $campo=>$tabla) {
            $filas = $this->db->query("SELECT nombre_$tabla AS nombre FROM tbl_$tabla ORDER BY nombre_$tabla");
            while ($r = $filas->fetch()) {
                $this->opciones[$campo][$r['nombre']] = $r['nombre'];
            }
        }
        $campos = array(1=>'vivienda', 23=>'aire', 34=>'movilidad', 47=>'dieta', 61=>'reciclaje');
        $filas = $this->db->query("SELECT tbl_indicador_id_indicador AS pregunta, id_alternativa AS id,
            descripcion_alternativa AS nombre FROM tbl_alternativa
            WHERE tbl_indicador_id_indicador IN (1,23,34,47,61) ORDER BY orden_alternativa, id_alternativa");
        while ($r = $filas->fetch()) {
            $campo = $campos[$r['pregunta']];
            $this->opciones[$campo][$r['id']] = preg_replace('/ \(.*/u', '', $r['nombre']);
        }
        foreach ($this->opciones as $campo=>$lista) {
            if (isset($this->dimensiones[$campo])) {
                $this->opciones[$campo]['nd'] = self::FALTA;
            }
        }
    }

    private function validar($entrada)
    {
        $f = array('desde'=>'2013-10-06', 'hasta'=>'', 'participacion'=>'primero', 'agrupar'=>'anio');
        foreach (array_merge(array('desde','hasta'), array_keys($this->opciones)) as $campo) {
            $valor = isset($entrada[$campo]) ? $entrada[$campo] : '';
            if ($valor === '') {
                if (!isset($f[$campo])) {
                    $f[$campo] = '';
                }
                continue;
            }
            if (!is_string($valor)) {
                throw new InvalidArgumentException();
            }
            if ($campo === 'desde' || $campo === 'hasta') {
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $valor, $m)
                    || !checkdate($m[2], $m[3], $m[1]) || $valor < '2013-10-06') {
                    throw new InvalidArgumentException();
                }
            } elseif (!isset($this->opciones[$campo][$valor])) {
                throw new InvalidArgumentException();
            }
            $f[$campo] = $valor;
        }
        if ($f['hasta'] !== '' && $f['hasta'] < $f['desde']) {
            throw new InvalidArgumentException();
        }
        return $f;
    }

    public function consultar($entrada)
    {
        $this->catalogo();
        $f = $this->validar($entrada);
        $selector = new Model_SeleccionCuestionarios($this->db);
        $bases = $selector->seleccionar($f['participacion']);
        $grupos = array();
        foreach (array_chunk($bases['ambiental'], 1000) as $ids) {
            $filas = $this->perfiles($ids);
            while ($r = $filas->fetch()) {
                $fecha = gmdate('Y-m-d', $r['fecha']);
                if ($fecha < $f['desde'] || ($f['hasta'] && $fecha > $f['hasta'])) {
                    continue;
                }
                $r['anio'] = substr($fecha, 0, 4);
                $r['edad'] = $this->edad($fecha, $r['nacimiento']);
                $r['hogar'] = $r['mayores'] > 0 && $r['menores'] !== null
                    ? min(7, $r['mayores'] + $r['menores']) : 'nd';
                foreach ($this->dimensiones as $campo=>$titulo) {
                    if ($campo === 'anio') {
                        continue;
                    }
                    if (!isset($this->opciones[$campo][$r[$campo]])) {
                        $r[$campo] = 'nd';
                    }
                    if ($f[$campo] !== '' && (string)$r[$campo] !== $f[$campo]) {
                        continue 2;
                    }
                }
                $clave = $r[$f['agrupar']];
                $grupos[$clave][] = $r['cuenta'];
            }
        }
        $serie = self::publicar($grupos, $f['agrupar']==='anio' ? array() : $this->opciones[$f['agrupar']]);
        return array('filtros'=>$f, 'opciones'=>$this->opciones, 'titulos'=>$this->dimensiones, 'serie'=>$serie);
    }

    private function edad($fecha, $nacimiento)
    {
        if (!$nacimiento || !checkdate((int)substr($nacimiento,5,2), (int)substr($nacimiento,8,2), (int)substr($nacimiento,0,4))) {
            return 'nd';
        }
        $edad = (int)substr($fecha,0,4) - (int)substr($nacimiento,0,4)
            - (int)(substr($fecha,5) < substr($nacimiento,5));
        if ($edad < 0 || $edad > 110) {
            return 'nd';
        }
        foreach (array(65,55,45,35,25,18) as $limite) {
            if ($edad >= $limite) {
                return $limite;
            }
        }
        return 'menor';
    }

    private function perfiles($ids)
    {
        // Solo IDs numéricos de la selección validada. Una fila por intento.
        $lista = implode(',', array_map('intval', $ids));
        return $this->db->query("SELECT c.tbl_usuario_id_usuario AS cuenta,
            UNIX_TIMESTAMP(c.fecha_cuestionario) AS fecha, u.fechaNac_usuario AS nacimiento,
            u.tbl_estado_nombre_estado AS estado, u.sexo_usuario AS sexo,
            u.tbl_instruccion_nombre_instruccion AS educacion, p.*
            FROM (SELECT r.tbl_cuestionario_id_cuestionario AS intento,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=1 THEN a.id_alternativa END) AS vivienda,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=7 THEN a.peso_alternativa END) AS mayores,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=8 THEN a.peso_alternativa END) AS menores,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=23 THEN a.id_alternativa END) AS aire,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=34 THEN a.id_alternativa END) AS movilidad,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=47 THEN a.id_alternativa END) AS dieta,
                MAX(CASE WHEN a.tbl_indicador_id_indicador=61 THEN a.id_alternativa END) AS reciclaje
                FROM tbl_cuestionario_has_tbl_alternativa r
                JOIN tbl_alternativa a ON a.id_alternativa=r.tbl_alternativa_id_alternativa
                WHERE r.tbl_cuestionario_id_cuestionario IN ($lista)
                AND r.tbl_indicador_id_indicador IN (1,7,8,23,34,47,61)
                GROUP BY r.tbl_cuestionario_id_cuestionario) p
            JOIN tbl_cuestionario c ON c.id_cuestionario=p.intento
            JOIN tbl_usuario u ON u.id_usuario=c.tbl_usuario_id_usuario");
    }

    /** Una única salida agregada para pantalla, tabla y descargas. */
    public static function publicar($grupos, $etiquetas)
    {
        if (!$grupos) {
            return array('estado'=>'vacio');
        }
        if (!$etiquetas) {
            ksort($grupos);
            // Unir los años de menor cobertura a un período contiguo.
            $periodos = array();
            $pendientes = array();
            foreach ($grupos as $anio=>$ids) {
                if (!$pendientes) {
                    $inicio = $anio;
                }
                $pendientes = array_merge($pendientes, $ids);
                if (count(array_unique($pendientes)) >= self::MINIMO) {
                    $periodos[$inicio == $anio ? $anio : "{$inicio}–{$anio}"] = $pendientes;
                    $pendientes = array();
                }
            }
            if ($pendientes) {
                if (!$periodos) {
                    return array('estado'=>'privado');
                }
                end($periodos);
                $inicio = (int) key($periodos);
                $periodos["{$inicio}–{$anio}"] = array_merge(array_pop($periodos), $pendientes);
            }
            $grupos = $periodos;
        } else {
            $grupos = array_replace(array_intersect_key($etiquetas, $grupos), $grupos);
        }
        $reservados = array();
        $filas = array();
        $total = 0;
        foreach ($grupos as $clave=>$cuentas) {
            $total += count($cuentas);
            if (count(array_unique($cuentas)) < self::MINIMO) {
                $reservados = array_merge($reservados, $cuentas);
            } else {
                $filas[$clave] = array('nombre'=>$etiquetas ? $etiquetas[$clave] : (string)$clave,
                    'n'=>count($cuentas));
            }
        }
        if ($reservados) {
            // Evitar que una sola celda pequeña se reconstruya por diferencia.
            if (count(array_unique($reservados)) < self::MINIMO && $filas) {
                $clave = null;
                foreach ($filas as $id=>$fila) {
                    if ($clave === null || $fila['n'] < $filas[$clave]['n']) {
                        $clave = $id;
                    }
                }
                $reservados = array_merge($reservados, $grupos[$clave]);
                unset($filas[$clave]);
            }
            if (!$filas || count(array_unique($reservados)) < self::MINIMO) {
                return array('estado'=>'privado');
            }
            $filas[] = array('nombre'=>'Grupos combinados por privacidad', 'n'=>count($reservados));
        }
        return array('estado'=>'ok', 'total'=>$total, 'filas'=>array_values($filas));
    }
}
