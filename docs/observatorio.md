# Selección de cuestionarios (#17)

Desde el editor, una vez inicializado Zend, usar el modelo en el servidor.

```php
$modelo = new Model_SeleccionCuestionarios();
$bases = $modelo->seleccionar('primero');
```

La consulta es de solo lectura y procesa lotes de 500 cuestionarios. Las tres listas contienen identificadores internos de cuestionario. Entregar al navegador únicamente agregados autorizados.

- `participacion` incluye intentos de encuestados desde el 06/10/2013 UTC con alguna respuesta, aunque no permitan calcular una huella comparable.
- `abandono` es el subconjunto de participación con estado comenzado. Puede incluir intentos en curso. El complemento indica finalización declarada.
- `ambiental` exige estado terminado y un recorrido completo sin duplicados. Se elige el primer intento válido por cuenta antes del filtrado temporal. También se admite `ultimo` o `todos`. Desempata el ID menor para primero y mayor para último. El orden de la lista no implica orden temporal.
- `motivos` cuenta cada cuestionario una sola vez, antes de elegir por cuenta. Su suma es `total`, el tamaño del inventario de auditoría. Los vacíos solo aparecen en este control interno. Se priorizan fecha, rol, ausencia de respuestas, duplicados, preguntas antiguas y luego la validación del recorrido. Los motivos ausentes equivalen a cero.

La lista de preguntas corresponde a la versión comparable. Los enlaces se leen de las alternativas actuales porque la base carece de versiones históricas. Revisar la compatibilidad antes de cambiar el catálogo. La validación reconstruye la ruta posible, sin inferir el orden de envío. No calcula puntuaciones.

## Verificación

Ejecutar `php tests/SeleccionCuestionariosTest.php` con PDO SQLite. La prueba usa datos sintéticos en memoria y no necesita credenciales.
