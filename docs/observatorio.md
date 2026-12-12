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

## Observatorio privado (#18)

En DEV, entrar con rol de editor a `/editor/observatorio`. Las rutas de estadísticas anteriores conservan sus permisos. La consulta nueva es de solo lectura y devuelve HTML privado sin caché. Los filtros viajan en la URL, por lo que las comparaciones pueden guardarse como marcadores. Las fechas incluyen ambos límites en UTC.

`Model_Observatorio::consultar` devuelve catálogos, selección y una serie agregada. Para probarla, ejecutar `php tests/ObservatorioTest.php` con PDO SQLite. El modelo usa la base ambiental del #17 antes del filtro, agrupa por cuenta o por intento según participación y trata valores fuera del catálogo como información faltante. La edad de DEV es aproximada por la seudonimización de fechas.

Cada grupo publicado exige 10 cuentas distintas. Se combinan años contiguos y se agrupan categorías pequeñas con una categoría adicional cuando su valor se pudiera calcular por resta. Si no queda una distribución segura se ocultan total, gráfico, tabla y descarga. El CSV usa las mismas celdas que la tabla. El umbral es por consulta y no evita inferencias entre consultas sucesivas, por lo que el acceso sigue limitado a editores.

### Comprobaciones de entrega

- Primera y última participación con 11.473 cuentas cada una, todas las participaciones con 15.746 cuestionarios. Entre 1,2 y 1,5 s en pruebas locales con la copia de desarrollo, MariaDB y Zend Mysqli.
- Pruebas sintéticas de roles, cumpleaños, intervalos inclusivos, selección vacía, cruces, faltantes y umbral con repetición de respuestas.
- Chromium a 320, 375 y 1280 px con estilos de Tailwind compilados localmente. Apertura con teclado, ampliación, Escape, recuperación del foco, envío de formulario y CSV.
