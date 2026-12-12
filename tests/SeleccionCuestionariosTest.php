<?php
// Ejecutar con PHP CLI y pdo_sqlite. La base de prueba solo existe en memoria.
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once dirname(__FILE__) . '/../www_zend/library/Model/SeleccionCuestionarios.php';

function comprobar($esperado, $actual)
{
    if ($esperado !== $actual) {
        throw new RuntimeException('Esperado ' . var_export($esperado, true)
            . ', obtenido ' . var_export($actual, true));
    }
}

function prepararBase($db)
{
    $db->sqliteCreateFunction('UNIX_TIMESTAMP', function ($fecha) {
        return strtotime($fecha . ' UTC');
    });
    $db->exec('CREATE TABLE tbl_usuario (id_usuario INTEGER PRIMARY KEY, rol_usuario TEXT);
        CREATE TABLE tbl_cuestionario (id_cuestionario INTEGER PRIMARY KEY, fecha_cuestionario TEXT,
            estatus_cuestionario TEXT, tbl_usuario_id_usuario INTEGER);
        CREATE TABLE tbl_alternativa (id_alternativa INTEGER PRIMARY KEY,
            tbl_indicador_id_indicador INTEGER, tbl_indicador_id_indicador_siguiente INTEGER);
        CREATE TABLE tbl_cuestionario_has_tbl_alternativa (tbl_cuestionario_id_cuestionario INTEGER,
            tbl_alternativa_id_alternativa INTEGER, tbl_indicador_id_indicador INTEGER);
        CREATE INDEX respuestas ON tbl_cuestionario_has_tbl_alternativa (tbl_cuestionario_id_cuestionario)');
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
prepararBase($db);
$db->exec("INSERT INTO tbl_usuario VALUES (1,'encuestado'),(2,'encuestado'),(3,'editor');
    INSERT INTO tbl_alternativa VALUES (70,7,8),(80,8,23),(97,23,24),(98,23,61),
        (99,24,61),(265,61,62),(268,62,62),(100,24,7)");

function intento($db, $id, $respuestas, $usuario = 1, $estado = 'terminado',
                 $fecha = '2013-10-06 00:00:00')
{
    $db->prepare('INSERT INTO tbl_cuestionario VALUES (?,?,?,?)')
        ->execute(array($id, $fecha, $estado, $usuario));
    $insertar = $db->prepare('INSERT INTO tbl_cuestionario_has_tbl_alternativa VALUES (?,?,?)');
    foreach ($respuestas as $par) {
        $insertar->execute(array($id, $par[1], $par[0]));
    }
}

// El orden físico difiere del recorrido. La alternativa 98 salta la pregunta 24.
$corta = array(array(61,265),array(23,98),array(7,70),array(8,80));
$larga = array(array(7,70),array(8,80),array(23,97),array(24,99),array(61,265));
intento($db, 1, $corta, 1, 'terminado', '2013-10-05 23:59:59');
intento($db, 2, $corta);
intento($db, 3, $larga, 2, 'terminado', '2025-01-01 00:00:00');
intento($db, 4, $corta, 2);
intento($db, 5, $corta, 3);
intento($db, 6, array(), 1, 'comenzado');
intento($db, 7, array(array(7,70)), 1, 'comenzado');
intento($db, 8, array_merge($corta, array(array(23,97))));
intento($db, 9, array_merge($corta, array(array(62,268))));
intento($db, 10, array_merge($corta, array(array(24,99))));
intento($db, 11, array(array(7,80)));
intento($db, 12, array_slice($larga, 0, 4));
intento($db, 13, array(array(7,70),array(8,80),array(23,97),array(24,100)));
for ($i = 14; $i <= 500; $i++) {
    intento($db, $i, array());
}
intento($db, 501, $larga);

$modelo = new Model_SeleccionCuestionarios($db);
$base = $modelo->seleccionar();
comprobar(array(2,4), $base['ambiental']);
comprobar(array(501,3), $modelo->seleccionar('ultimo')['ambiental']);
comprobar(array(2,3,4,501), $modelo->seleccionar('todos')['ambiental']);
comprobar(array(2,3,4,7,8,9,10,11,12,13,501), $base['participacion']);
comprobar(array(7), $base['abandono']);
comprobar(501, $base['total']);
comprobar($base['total'], array_sum($base['motivos']));
comprobar(array('anterior'=>1, 'valido'=>4, 'rol'=>1, 'vacio'=>488, 'incompleto'=>2,
    'duplicado'=>1, 'pregunta_antigua'=>1, 'fuera_de_ruta'=>1, 'alternativa_invalida'=>1,
    'enlace_invalido'=>1), $base['motivos']);
echo "Selección de cuestionarios correcta\n";
