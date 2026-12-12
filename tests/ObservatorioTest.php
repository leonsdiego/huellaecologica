<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
$raiz = dirname(__FILE__) . '/../www_zend';
set_include_path($raiz . '/library' . PATH_SEPARATOR . get_include_path());
require_once 'Zend/Loader/Autoloader.php';
Zend_Loader_Autoloader::getInstance()->setFallbackAutoloader(true);
require $raiz . '/application/configs/acl.php';

function verificarObs($condicion, $mensaje)
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

foreach (array(null, 'visitante', 'encuestado', 'editor') as $rol) {
    verificarObs($acl->isAllowed($rol, 'editor', 'observatorio') === ($rol === 'editor'), 'ACL');
}
$serie = Model_Observatorio::publicar(array(2024=>range(1,20),2025=>range(1,10),2026=>array(1)),array());
verificarObs($serie['filas'][1] === array('nombre'=>'2025–2026','n'=>11), 'Período combinado');
$serie = Model_Observatorio::publicar(array('x'=>range(1,15),'y'=>range(16,25),'z'=>array(26)),
    array('x'=>'X','y'=>'Y','z'=>'Z'));
verificarObs($serie['total']===26 && $serie['filas'][1]['n']===11, 'Protección complementaria');

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->sqliteCreateFunction('UNIX_TIMESTAMP', function ($fecha) { return strtotime($fecha . ' UTC'); });
$db->exec("CREATE TABLE tbl_usuario (id_usuario INTEGER, rol_usuario TEXT, fechaNac_usuario TEXT,
    tbl_estado_nombre_estado TEXT, sexo_usuario TEXT, tbl_instruccion_nombre_instruccion TEXT);
    CREATE TABLE tbl_cuestionario (id_cuestionario INTEGER, fecha_cuestionario TEXT,
        estatus_cuestionario TEXT, tbl_usuario_id_usuario INTEGER);
    CREATE TABLE tbl_alternativa (id_alternativa INTEGER, tbl_indicador_id_indicador INTEGER,
        tbl_indicador_id_indicador_siguiente INTEGER, peso_alternativa INTEGER, descripcion_alternativa TEXT, orden_alternativa INTEGER);
    CREATE TABLE tbl_cuestionario_has_tbl_alternativa (tbl_cuestionario_id_cuestionario INTEGER,
        tbl_alternativa_id_alternativa INTEGER, tbl_indicador_id_indicador INTEGER);
    CREATE TABLE tbl_estado (nombre_estado TEXT);
    CREATE TABLE tbl_instruccion (nombre_instruccion TEXT);
    INSERT INTO tbl_estado VALUES ('Miranda');
    INSERT INTO tbl_instruccion VALUES ('Superior');
    INSERT INTO tbl_alternativa VALUES (27,7,8,1,'1',1),(36,8,1,0,'0',1),(2,1,23,0,'Casa',1),
    (98,23,34,0,'No',1),(141,34,47,0,'Público',1),(202,47,61,0,'Omnívoro',1),(265,61,62,0,'Sí',1)");
for ($i=1; $i<=20; $i++) {
    $id = ($i-1)%10 + 1;
    $dia = $i<=10 ? '01' : '02';
    if ($i<=10) {
        $db->exec("INSERT INTO tbl_usuario VALUES ($id,'encuestado','2000-01-02','Miranda','Mujer','Superior')");
    }
    $db->exec("INSERT INTO tbl_cuestionario VALUES ($i,'2025-01-$dia','terminado',$id);
        INSERT INTO tbl_cuestionario_has_tbl_alternativa
        SELECT $i,id_alternativa,tbl_indicador_id_indicador FROM tbl_alternativa");
}
$obs = new Model_Observatorio($db);
$filtros = array('desde'=>'2025-01-01','hasta'=>'2025-01-01','estado'=>'Miranda','edad'=>'18',
    'educacion'=>'Superior','sexo'=>'Mujer','hogar'=>'1','vivienda'=>'2','aire'=>'98','movilidad'=>'141',
    'dieta'=>'202','reciclaje'=>'265','agrupar'=>'estado');
$r = $obs->consultar($filtros);
verificarObs($r['serie']['total']===10 && $r['serie']['filas'][0]['nombre']==='Miranda','Cruce inclusivo');
$r = $obs->consultar(array('participacion'=>'ultimo','edad'=>'25'));
verificarObs($r['serie']['total']===10, 'Cumpleaños');
$r = $obs->consultar(array('desde'=>'2025-01-02'));
verificarObs($r['serie']===array('estado'=>'vacio'),'Elegir antes de filtrar');
$db->exec("UPDATE tbl_usuario SET sexo_usuario=NULL WHERE id_usuario=10");
$r = $obs->consultar(array('participacion'=>'todos','sexo'=>'Mujer'));
verificarObs($r['serie']===array('estado'=>'privado'),'18 intentos de 9 cuentas');
$r = $obs->consultar(array('sexo'=>'nd'));
verificarObs($r['serie']===array('estado'=>'privado'),'Sin información');
foreach (array(array('desde'=>'2025-02-29'), array('participacion'=>'otro'), array('sexo'=>array())) as $entrada) {
    try {
        $obs->consultar($entrada);
        throw new RuntimeException('Filtro inválido aceptado');
    } catch (InvalidArgumentException $e) {}
}
echo "Observatorio correcto\n";
