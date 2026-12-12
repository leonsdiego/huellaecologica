<?php 

class Model_Indicador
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

	public function getIndicador($id)
	{
		return Model_Mapper_Indicador::getInstance()->getIndicador($id);
	}
	
	public function getIndicadores()
	{
		return Model_Mapper_Indicador::getInstance()->getIndicadores();
	}
	
	public function getIndicadoresByGrupo($idGrupo)
	{
		return Model_Mapper_Indicador::getInstance()->getIndicadorByGrupo($idGrupo);
	}
	
	public function getIndicadorByFicha($ficha)
	{
		return Model_Mapper_Indicador::getInstance()->getIndicadorByFicha($ficha);
	}
	
	public function getGrupoByIndicador($idIndicador)
	{
		return Model_Mapper_Indicador::getInstance()->getGrupoByIndicador($idIndicador);
	}
	
	public function fichaExiste($ficha)
	{
		if( null != Model_Indicador::getIndicadorByFicha($ficha))
		{
			return true;
		}
		return false;
	}
	
	public function setCabeza($idIndicadorCabeza)
	{
		$cabeza = array('tbl_indicador_id_indicador_anterior'=>$idIndicadorCabeza);
		return Model_Mapper_Indicador::getInstance()->setCabeza($idIndicadorCabeza,$cabeza);
	}
	
	public function getCabeza()
	{
		return Model_Mapper_Indicador::getInstance()->getCabeza();
	}
	
	public function getSiguiente($id)
	{
		return Model_Mapper_Indicador::getInstance()->getSiguiente($id);
	}
	
	public function getCabezaDeGrupo($idGrupo)
	{
		return Model_Mapper_Indicador::getInstance()->getCabezaDeGrupo($idGrupo);
	}
	
	public function updateIndicador($fila)
	{
		return Model_Mapper_Indicador::getInstance()->updateIndicador($fila);
	}
	
	public function insertIndicador($fila)
	{
		return Model_Mapper_Indicador::getInstance()->insertIndicador($fila);
	}
	
	public function contarIndicadoresByGrupo()
	{
		return Model_Mapper_Indicador::getInstance()->contarIndicadoresByGrupo();
	}
	
	public function cuentaIndicador($id)
	{
		return Model_Mapper_Indicador::getInstance()->cuentaIndicador($id);
	}
	
	/* FORMULAS */
	
	/*
	*	Habitantes de la vivienda, usado como divisor en las formulas 2 y 3.
	*	Siempre devuelve al menos 1 para no dividir entre cero (PHP 8 lanza DivisionByZeroError).
	*/
	public function getCantidadHabitantes($idCuestionario)
	{
		$mayores = $this->getResultadoHabitantes('mayoresvivienda',$idCuestionario);
		$menores = $this->getResultadoHabitantes('menoresvivienda',$idCuestionario);
		$habitantes = doubleval($mayores)+doubleval($menores);
		if ($habitantes <= 0) {
			//Sin respuestas utilizables: cuenta solo a la persona que responde.
			return 1.0;
		}
		return doubleval($habitantes);
	}

	/*
	*	Resultado guardado para una pregunta de habitantes. Si se guardo 0
	*	(el inicio del cuestionario guardaba 0 para la primera pregunta),
	*	lo recalcula con la alternativa elegida: peso * factor.
	*/
	private function getResultadoHabitantes($ficha,$idCuestionario)
	{
		$resultado = doubleval(Model_CuestionarioAlternativa::getInstance()->getResuladoAlternativaCuestionarioByFichaIndicador($ficha,$idCuestionario));
		if ($resultado > 0) {
			return $resultado;
		}
		$indicador = $this->getIndicadorByFicha($ficha);
		if (!$indicador) {
			return 0.0;
		}
		$respuesta = Model_CuestionarioAlternativa::getInstance()->getAlternativa($idCuestionario,$indicador['id_indicador']);
		if (!$respuesta) {
			return 0.0;
		}
		$factor = Model_FactorConversion::getInstance()->getFactorConversion($indicador['tbl_factorConversion_id_factorConversion']);
		$valorFactor = ($factor && isset($factor['valor_factorConversion'])) ? doubleval($factor['valor_factorConversion']) : 1.0;
		return doubleval($respuesta['peso_alternativa']) * $valorFactor;
	}
	
	public function getCantidadHabitaciones($idCuestionario)
	{
		$habitaciones = Model_CuestionarioAlternativa::getInstance()->getResuladoAlternativaCuestionarioByFichaIndicador('cantidadhabitaciones',$idCuestionario);
		echo '<pre>Habitaciones: '.$habitaciones.'</pre>';
		return double($habitaciones);
	}
	
	
}