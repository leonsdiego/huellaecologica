<?php

class Model_Portada
{
    const FICHA = 'portadaTextos';

    const OPCIONALES = array('etiqueta', 'destacado', 'nota');

    public static function bloques()
    {
        return array('sidebar1' => 'Primera tarjeta', 'sidebar2' => 'Segunda tarjeta', 'contenido1' => 'Sección del proyecto');
    }

    // Etiqueta del editor y valor inicial para sitios sin ficha de portada.
    public static function campos()
    {
        return array(
            'pagina' => array('Título de la pestaña', 'Calcula tu huella ecológica'),
            'etiqueta' => array('Texto sobre el título', 'Huella ecológica individual · Venezuela'),
            'titulo' => array('Título', '¿Cuánto planeta necesitas para'),
            'destacado' => array('Final del título en verde', 'vivir como vives?'),
            'descripcion' => array('Introducción', 'Cuéntanos qué comes, cómo te mueves y qué consumes en casa. Calcula tu huella en hectáreas globales y descubre cómo reducirla.'),
            'calcular' => array('Botón principal', 'Calcular mi huella'),
            'login' => array('Botón para visitantes sin sesión', 'Iniciar sesión'),
            'perfil' => array('Botón para usuarios con sesión', 'Mi perfil'),
            'nota' => array('Nota bajo los botones', 'Tus resultados se guardan en tu perfil.'),
            'enlace1' => array('Enlace de la primera tarjeta', 'Más información'),
            'enlace2' => array('Enlace de la segunda tarjeta', 'Más información')
        );
    }

    public static function textos()
    {
        $fila = Model_Informacion::getInstance()->getInformacion(self::FICHA);
        $guardados = $fila ? json_decode($fila['contenido_informacion'], true) : array();
        $textos = array();
        foreach (self::campos() as $clave => $campo) {
            $textos[$clave] = isset($guardados[$clave]) && is_string($guardados[$clave])
                ? $guardados[$clave] : $campo[1];
        }
        return $textos;
    }

    public static function guardar($textos)
    {
        $modelo = Model_Informacion::getInstance();
        $fila = $modelo->getInformacion(self::FICHA);
        $contenido = json_encode($textos, JSON_THROW_ON_ERROR);
        if ($fila) {
            $modelo->updateInformacion(array(
                'id_informacion' => $fila['id_informacion'],
                'contenido_informacion' => $contenido
            ));
        } else {
            $modelo->insertInformacion(array(
                'ficha_informacion' => self::FICHA,
                'titulo_informacion' => 'Textos de portada',
                'ubicacion_informacion' => 'index',
                'contenido_informacion' => $contenido
            ));
        }
    }
}
