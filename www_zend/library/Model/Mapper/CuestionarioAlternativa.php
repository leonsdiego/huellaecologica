<?php 

class Model_Mapper_CuestionarioAlternativa
{

	private static $_instance;
	
	public static function getInstance()
	{
		if(null == self::$_instance)
		{
			self::$_instance = new self;
		}
		return self::$_instance;
	}

	private function __construct(){}

	public function insertRespuesta($idCuestionario,$idAlternativa,$resultado,$idIndicador,$grupo,$idConsejo,$cuenta)
	{
		$fila = array(
						'tbl_cuestionario_id_cuestionario' => $idCuestionario,
						'tbl_alternativa_id_alternativa' => $idAlternativa,
						'resultado_cuestionario_alternativa' => doubleval($resultado),
						'tbl_indicador_id_indicador' => $idIndicador);
		// Estas columnas solo existen en algunas bases de datos (huellaec_dev).
		// La base de produccion (huellaec_www) no las tiene: grupo, consejo y cuenta
		// se obtienen con JOIN a tbl_indicador y tbl_alternativa al leer los resultados.
		$extras = array(
						'tbl_grupo_id_grupo' => $grupo,
						'tbl_consejo_id_consejo' => $idConsejo,
						'resultado_cuenta_cuestionario_alternativa' => $cuenta);
		$columnas = $this->getColumnas();
		foreach ($extras as $columna => $valor) {
			if (in_array($columna, $columnas)) {
				$fila[$columna] = $valor;
			}
		}
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->insert('tbl_cuestionario_has_tbl_alternativa',$fila);
	}

	private $_columnas = null;

	private function getColumnas()
	{
		if (null === $this->_columnas) {
			$db = Zend_Db_Table::getDefaultAdapter();
			$this->_columnas = array_keys($db->describeTable('tbl_cuestionario_has_tbl_alternativa'));
		}
		return $this->_columnas;
	}

	/*
	*	Expresion SQL para grupo, consejo o "cuenta" de una respuesta.
	*	Si la tabla guarda el valor con la respuesta (huellaec_dev), se usa ese valor,
	*	asi editar una pregunta no cambia resultados ya terminados. Para respuestas
	*	sin valor guardado (o bases sin la columna, como huellaec_www) se usa la
	*	definicion actual de la pregunta o alternativa.
	*/
	private function columnaGuardada($columna,$respaldo)
	{
		if (in_array($columna, $this->getColumnas())) {
			return 'COALESCE(ca.' . $columna . ', ' . $respaldo . ')';
		}
		return $respaldo;
	}

	
	public function getCuestionarioByAlternativa($idAlternativa)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()	->from(('tbl_cuestionario_has_tbl_alternativa'),'tbl_cuestionario_id_cuestionario')
											->where('tbl_alternativa_id_alternativa = ?',$idAlternativa));
	}
	
	public function contarAlternativas($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()->from(array("c"=>"tbl_cuestionario_has_tbl_alternativa"),array("cant"=>"COUNT(c.tbl_alternativa_id_alternativa)"))
											->where('c.tbl_cuestionario_id_cuestionario = ?',$idCuestionario));
	}
	
	public function getResultadoByIndicadorCuestionario($idCuestionario,$idIndicador)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		$resultado = $db->fetchRow($db->select()	->from('tbl_cuestionario_has_tbl_alternativa',array('resultado'=>											'resultado_cuestionario_alternativa'))
													->where('tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
													->where('tbl_indicador_id_indicador = ?',$idIndicador));
		return doubleval($resultado['resultado']);
	}
	
	public function getConsejosByCuestionario($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		$consejo = $this->columnaGuardada('tbl_consejo_id_consejo','a.tbl_consejo_id_consejo');
		return $db->fetchAll($db->select()	->distinct()
											->from(array("ca"=>"tbl_cuestionario_has_tbl_alternativa"),array('tbl_consejo_id_consejo'=>new Zend_Db_Expr($consejo)))
											->where('ca.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->join(array('a'=>'tbl_alternativa'),'a.id_alternativa = ca.tbl_alternativa_id_alternativa',array())
											->join(array('c'=>'tbl_consejo'),'c.id_consejo = ' . $consejo)
											->join(array('g'=>'tbl_grupo'),'c.tbl_grupo_id_grupo = g.id_grupo'));
	}
	
	public function resultadoExiste($idCuestionario,$idIndicador)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()	->from(array("c"=>"tbl_cuestionario_has_tbl_alternativa"),array("cant"=>"COUNT(c.tbl_alternativa_id_alternativa)"))
											->where('c.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->where('c.tbl_indicador_id_indicador = ?',$idIndicador));
	}
	
	public function getAlternativa($idCuestionario,$idIndicador)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()	->from(array('c'=>'tbl_cuestionario_has_tbl_alternativa'))
											->where('c.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->where('c.tbl_indicador_id_indicador = ?',$idIndicador)
											->join(array('a' => 'tbl_alternativa'),'c.tbl_alternativa_id_alternativa = a.id_alternativa'));
	}
	
	/*
	*
	*	RESULTADOS
	*
	*/
	
	public function getHuella($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		$cuenta = $this->columnaGuardada('resultado_cuenta_cuestionario_alternativa','i.cuenta_indicador');
		return $db->fetchAll($db->select()	->from(array('ca'=>'tbl_cuestionario_has_tbl_alternativa'),
												array('resultado'=>'ca.resultado_cuestionario_alternativa'))
											->join(array('i'=>'tbl_indicador'),'i.id_indicador = ca.tbl_indicador_id_indicador',array())
											->where('ca.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->where($cuenta . ' = 1'));
	}
	
	public function getResultadosByCuestionario($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		$grupo = $this->columnaGuardada('tbl_grupo_id_grupo','i.tbl_grupo_id_grupo');
		return $db->fetchAll($db->select()	->from(array('ca'=>'tbl_cuestionario_has_tbl_alternativa'),
												array('resultado'=>'ca.resultado_cuestionario_alternativa','grupo'=>new Zend_Db_Expr($grupo)))
											->join(array('i'=>'tbl_indicador'),'i.id_indicador = ca.tbl_indicador_id_indicador',array())
											->where('ca.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->order(new Zend_Db_Expr($grupo . ' ASC')));
	}
	
	public function getResultadosByGrupo($idCuestionario,$idGrupo)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		$cuenta = $this->columnaGuardada('resultado_cuenta_cuestionario_alternativa','i.cuenta_indicador');
		$grupo = $this->columnaGuardada('tbl_grupo_id_grupo','i.tbl_grupo_id_grupo');
		return $db->fetchAll($db->select()	->from(array('ca'=>'tbl_cuestionario_has_tbl_alternativa'),array('resultado'=>'ca.resultado_cuestionario_alternativa'))
											->join(array('i'=>'tbl_indicador'),'i.id_indicador = ca.tbl_indicador_id_indicador',array())
											->where('ca.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->where($cuenta . ' = 1')
											->where($grupo . ' = ?',$idGrupo));
	}
	
	
	public function getAlternativasByCuestionario($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchAll($db->select()	->from(	array('c' => 'tbl_cuestionario_has_tbl_alternativa'),'c.tbl_alternativa_id_alternativa')
											->where('c.tbl_cuestionario_id_cuestionario = ?',$idCuestionario)
											->join(array('a' => 'tbl_alternativa'),'c.tbl_alternativa_id_alternativa = a.id_alternativa'));
	}
	
	//No se usa (verificar)
	public function getUltimaAlternativa()
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->query('SELECT tbl_alternativa_id_alternativa, max(orden_cuestionario_alternativa) FROM tbl_cuestionario_has_tbl_alternativa GROUP BY tbl_alternativa_id_alternativa'));
            
	}
	
	//No se usa (verficar)
	public function getAlternativaByOrden($orden)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()	->from(('tbl_cuestionario_has_tbl_alternativa'),'orden_cuestionario_alternativa')
											->where('tbl_alternativa_id_alternativa = ?',$orden));
	}
	
	//No se usa (verificar)
	public function getSiguiente($idCuestionario)
	{
		$db = Zend_Db_Table::getDefaultAdapter();
		return $db->fetchRow($db->select()	->from(('tbl_cuestionario_has_tbl_alternativa'),'tbl_encuesta_id_encuesta')
											->where('tbl_indicador_id_indicador = ?',$idIndicador));
	}
}
