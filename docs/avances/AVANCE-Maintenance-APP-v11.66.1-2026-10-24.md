# Avance v11.66.1 · 24 de octubre de 2026

## Problema revisado

Seed falla con UnableToListContents en tres ejecuciones del log aportado.
No se registró la ruta del fallo. El resultado aportado informa cero escrituras de negocio.

## Cambio aplicado

El recorrido anterior entraba en carpetas privadas de trabajo antes de excluirlas.
Ahora se excluyen antes de recorrerlas. Las carpetas de datos ilegibles provocan un error con disco y ruta; no se omiten para simular un seed completo.
Se rechazan enlaces y se comprueba la lectura de los archivos para calcular su integridad.
El resumen conserva los conteos de lectura aunque el empaquetado falle.
El log conserva la excepción original para investigar errores no previstos.

## Aplicación

Usar Actualizar.cmd con la ruta del proyecto y después generar Seed en Administración.
No es necesario borrar datos para intentar generar el paquete.
Se conserva el actualizador estándar, sus limpiezas de caché y el reinicio de workers.
No se añaden respaldos automáticos ni importaciones de negocio durante la actualización.

## Verificación y límites

Verificados hashes, integridad ZIP, exclusión previa al recorrido y límite de 300 líneas de los archivos de código modificados.
Se añaden seis pruebas de inventario. No se ejecutaron PHP/PHPUnit ni Docker/Windows en este entorno, donde no están disponibles.
La causa concreta de permisos o ruta de la instalación sigue sin estar acreditada por el log original.
La comprobación real pendiente es generar Seed en la PC y revisar el resultado si hay observaciones.
