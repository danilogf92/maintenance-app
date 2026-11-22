# Maintenance APP — Avance v11.66.0

**Fecha:** 24 de octubre de 2026. **Base:** código de esta entrega; instalación en la PC del usuario por verificar.

## Cambios de esta entrega

La gestión de datos se concentra en tres acciones. Los procesos se ejecutan en la cola data-imports y conservan un resultado por ejecución. La configuración detallada queda en Opciones avanzadas.

| Acción | Comportamiento implementado | Límites |
| --- | --- | --- |
| Importar datos | Lee DataSanitized del origen conectado, conserva una entrada de trabajo, valida identidades y usa los adaptadores existentes. | Las fuentes sin adaptador se reportan pendientes; no se inventan entidades ni relaciones. |
| Borrar datos | Borra datos de negocio y otros usuarios con transacción y orden por FK. | Se conserva la cuenta SuperAdmin protegida, su institución, vínculo Google, autorización base e historial de operaciones. No borra el origen externo. |
| Seed de datos | Genera un paquete de registros cifrados, migraciones, archivos y AplicarSeed.cmd. | La generación no modifica la base. Aplicarlo requiere base vaciada, mismo esquema, misma APP_KEY y cuenta protegida. |

La actualización de código ya no importa datos de negocio automáticamente. Mantiene migraciones, permisos y configuración base, y registra un resultado propio.

## Resumen de cada operación

Se conserva referencia de ejecución, usuario, versión, fecha/hora, duración, entidades leídas/creadas/actualizadas/existentes/en conflicto/rechazadas/pendientes/borradas, observaciones y siguiente acción. Los archivos y relaciones se reportan según la medición disponible; no se presentan documentos ya existentes como copias nuevas.

El ZIP incluye status.json, errors.json, ack.json y resumen.md. Las cargas específicas anteriores conservan su historial y ahora añaden summary.json y resumen.md. Tiempos y versiones anteriores no registrados se muestran como no disponibles.

## Origen e importación

La ruta continúa en data/configuracion.ini. El comando de instalación/arranque conecta esa carpeta en modo de solo lectura a app y data-worker mediante un archivo Compose local generado, excluido de Git. Cambiar la ruta requiere reiniciar con Iniciar.cmd. Los procesos web no ejecutan PowerShell ni comandos arbitrarios en la PC.

Adaptadores disponibles: clientes A, centros B, marcas N, modelos O, equipos C, tickets F, servicios K, ingenieros T, historiales QC/RC, contratos D, asociaciones DB y protocolos/pasos GB/HB. Se mantienen las validaciones de los adaptadores: ciertos datos nuevos pueden ser rechazados si incumplen su formato; el resumen lo indica.

Los contratos importados quedan inactivos para revisión. Sus asociaciones no generan coberturas ni visitas sin confirmar vigencia. Se conserva el criterio de cumplimiento al completar un servicio vinculado a la visita.

## Arquitectura y seguridad

Se mantienen PHP 8.3, Laravel, Livewire, Filament, MariaDB, Spatie Permission, Socialite y WeasyPrint. Las versiones exactas de dependencias no cambian respecto al lockfile anterior. El worker de datos admite operaciones de hasta 900 segundos y su retry_after es mayor que ese plazo.

Las operaciones generales y paquetes seed están reservados al SuperAdmin activo. El borrado exige confirmación escrita y verifica de nuevo el rol al ejecutar. No se desactivan claves foráneas. Un fallo de la transacción conserva los datos anteriores; la limpieza de archivos posterior conserva observaciones si no puede terminar. Los jobs evitan repetir una ejecución ya finalizada.

El seeder contiene datos reales: registros cifrados con la clave de aplicación y adjuntos privados en el ZIP. La clave no se exporta. No debe subirse a Git. No incluye sesiones, tokens de restablecimiento, cachés, trabajos ni generaciones PDF temporales como datos a reconstruir. Las definiciones de autorización se conservan en la instalación y se verifican antes de aplicar.

MFA, recuperación autónoma de contraseña/cuenta y respaldos programados siguen pendientes de implementación. La generación manual de un seed no constituye un sistema de respaldos programados.

## Base de datos

Se añade data_operations, con tipo, estado, solicitante, cuenta protegida, versión, etapa, resúmenes, observaciones y fechas. data_import_runs incorpora started_at y context para nuevos resultados. El esquema documentado pasa de 55 a 56 tablas, sin contar migrations.

Las relaciones operativas de equipos, tickets, servicios, contratos y protocolos se conservan. El informe v11.65.0 contiene sus diagramas completos y la base objetivo; las acciones de datos que allí figuraban pendientes se sustituyen por el estado de este documento.

## Actualizaciones

Actualizar.cmd guarda versión anterior/nueva, etapas, comprobaciones, archivos nuevos/modificados/sin cambios, avisos y estado final en .maintenance-updates/results. Se conserva también resumen.md. Gestión de datos permite consultarlo y descargarlo. Un fallo no se marca como actualización completa ni provoca una reversión automática de migraciones.

## Pendientes reales

- Completar adaptadores de las fuentes no soportadas: contactos, cronograma histórico, repuestos, documentación y otras tablas pendientes.
- Resolver errores y conflictos con los resultados de la instalación real.
- Confirmar coberturas y condiciones contractuales por equipo.
- Probar el acceso a la carpeta montada en Docker Desktop Windows y el volumen completo de archivos del usuario.
- Completar MFA, recuperación y diseño/ejecución de respaldos configurables.
- Aceptación visual y medición de rendimiento en el entorno instalado.

## Evidencia

Las pruebas de esta entrega se describen en VALIDACION.md del bundle. Se verifican importación repetida, pendientes sin adaptador, permisos, integridad, vaciado, preservación del usuario/Google, rollback por error, generación y aplicación de seeder con archivos, resultados de cargas anteriores e historial de actualizaciones. Las pruebas usan datos y base aislados. No acreditan que ya se haya aplicado la versión en la PC del usuario.
