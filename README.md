# Maintenance APP — v11.69.0

Aplicación de mantenimiento de equipos con Laravel, Livewire y Filament. Administración y operación están separadas. Las listas conservan todos sus registros, sin paginación.

## Protocolos completos v11.69.0

Corrección de la barra de acciones, tabla con textos completos y acceso a una ficha de lectura independiente. En Protocolos, usa Todas las columnas y abre un registro → Abrir ficha completa. Los pasos se pueden consultar, buscar, expandir e imprimir con sus archivos de referencia. El menú lateral abre la sección activa y funciona como acordeón. No requiere reimportar. Actualiza cuando haya terminado cualquier importación en curso.

## Carga de pendientes v11.68.1

Tras actualizar, ejecuta `CargarPendientes.cmd` desde la raíz del proyecto o pulsa Importar datos. B y D aceptan identidades incompletas con etiquetas provisionales visibles y originales cifrados. Los contratos nuevos permanecen inactivos. LB/OE/WB se cargan con los importadores existentes. No se borran datos ni se duplican orígenes; revisa los resultados de la operación. Detalles en `docs/avances/AVANCE-Maintenance-APP-v11.68.1-2026-10-25.md`.

## Administración renovada

La portada administrativa ofrece accesos autorizados, resumen de usuarios/roles/plantillas y última operación para SuperAdmin. Diseño verde petróleo y menta, menú agrupado, formularios por secciones, muestras de color y tarjetas de gestión de datos. La actualización visual no requiere importar otra vez. Detalles y puntos de personalización en `docs/avances/AVANCE-Maintenance-APP-v11.68.0-2026-10-25.md`.

## Ejecutar en Windows

Requiere Docker Desktop. El código PHP y sus dependencias se ejecutan dentro de Docker.

- Aplicación: http://localhost:8611
- Administración: http://localhost:8611/admin
- phpMyAdmin: http://localhost:8610
- MariaDB local: 127.0.0.1:3611; entre contenedores: mariadb:3306.

Instalación inicial: usa `Instalar.cmd` o el flujo de `Iniciar.cmd`. Crea tu propio SuperAdmin con `docker compose exec app php artisan template:setup correo@ejemplo.com`; no hay contraseña pública predeterminada. Para una instalación existente, descarga el bundle, descomprímelo en Update y ejecuta desde su carpeta:

```cmd
Actualizar.cmd "C:\Users\danil\OneDrive\Documentos\DevelopmentDanilo\maintenance-app"
```

El bundle completo reemplaza el código incluido. Conserva `.env`, APP_KEY, configuración de origen y datos existentes; no genera respaldos automáticos. Detiene los servicios, valida hashes, instala dependencias, aplica migraciones, renueva cachés y reinicia workers. Si falla, corrige el error indicado y repite el mismo comando. No uses `down -v` para actualizar.

## Datos reales desde carpeta

1. Configura `data/configuracion.ini` con una sola línea `dir="RUTA_ABSOLUTA_DEL_ORIGEN"`.
2. `data/LeerDatos.cmd` inventaría únicamente las carpetas DataSanitized; no importa sus registros.
3. Admin → Gestión de datos muestra las tres operaciones y su historial. Opciones avanzadas conserva inventario, correspondencias y relaciones. El resumen incluye los pendientes reales de la base de datos.
4. La actualización conecta la carpeta del INI en modo de solo lectura. Pulsa Importar datos: el proceso lee DataSanitized y ejecuta los adaptadores disponibles en orden por la cola data-imports. Las fuentes sin adaptador quedan en el resumen como pendientes.
5. Descarga el resultado de cada carga para compartir ACK, estado y errores. Preparado no significa importado.

Repetir preparaciones: `data/PrepararClientes.cmd`, `data/PrepararHistoriales.cmd` y `data/PrepararContratos.cmd`. Los originales se conservan cifrados. IDs de origen y locales se resuelven explícitamente, sin fusionar personas o entidades por nombres.

Desde 11.66.0 la pantalla principal tiene Importar datos, Borrar datos y Seed de datos, reservados al SuperAdmin. Borrar exige escribir BORRAR DATOS y conserva la cuenta SuperAdmin protegida, su institución, su vínculo Google y las definiciones de roles/permisos. El origen externo y los resultados se conservan. Desde 11.66.2 Seed crea datos de ejemplo directamente en la base, con claves SEED-, conservando los registros existentes. El resumen informa creados y existentes. Los paquetes exportados en versiones anteriores conservan su aplicación explícita.

## Contratos y calendario

- Cada contrato tiene muchos equipos. Cada equipo tiene cobertura propia, con mes inicial y final incluidos.
- La carga D importa número y nombre originales y resuelve el cliente. Los contratos nuevos quedan inactivos para revisión.
- La carga DB conserva asociaciones en `contract_equipment_sources`; no inventa meses de cobertura.
- Revisa y activa el contrato. En Equipos y cumplimiento selecciona Definir cobertura de este equipo, confirma la vigencia y después crea su plan.
- El plan define frecuencia y compromiso propios. La cantidad explícita es total para su vigencia, no automáticamente anual.
- El calendario ofrece año, mes, semana y día, diferenciando contrato y equipo independiente. Los planes mensuales no reciben un día ficticio.
- Una visita se cumple al completar un servicio de su ticket. Cerrar solo el ticket no la cumple. Dos servicios no suman dos visitas; reabrir el único servicio completado recalcula el cumplimiento.

La fuente AC del cronograma histórico requiere validar fechas y vínculos antes de adaptarse. R/X contienen asociaciones de contactos; falta su tabla maestra para importar las personas. No se crean nombres o datos de ejemplo para resolver estos pendientes.

## Estructura y mantenimiento

`app/Modules` separa Configuration, Actions, Queries, Models y UI por entidad. Los módulos tienen README con reglas y archivos a modificar. El código propio conserva un máximo de 300 líneas por archivo.

- DataManagement: preparación, correspondencias, importaciones y diagnósticos.
- Contracts y MaintenancePlans: coberturas, frecuencias, calendario y cumplimiento.
- Contacts: personas y vínculos operativos, separados de usuarios de acceso.
- MaintenanceProtocols: protocolos y sus aplicaciones durante el servicio.
- Reports: plantillas configurables y generación PDF por cola.

## Git y datos privados

`.gitignore` excluye `.env`, dependencias, datos reales de `database/imports`, configuración y resultados operativos de `data`, runtime de `storage` y ejecuciones de actualización. Conserva scripts Windows y `public/build`, porque la instalación actual necesita los compilados. El ignore no elimina automáticamente archivos ya rastreados ni reescribe el historial.

Una clonación nueva necesita su origen de datos externo para los importadores y pruebas que dependen de datos recibidos. Las pruebas funcionales nuevas usan fixtures aislados; no importan datos ficticios a producción.

## Validación

Las pruebas se ejecutan en base aislada: `docker compose exec app php artisan test`. No ejecutarlas contra una base productiva. Las pruebas de colas verifican congelación de paquetes, integridad, permisos, conflictos y repetición sin duplicados.

## Resultados de operaciones y actualizaciones

Cada operación registra usuario, versión, inicio/fin, duración, cantidades por entidad, observaciones, relaciones, archivos y siguiente acción. Se descarga un ZIP con status.json, errors.json, ack.json y resumen.md. Los resultados de importadores anteriores ahora incluyen summary.json y resumen.md sin inventar tiempos o versiones que no se registraron.

Actualizar.cmd guarda su resultado en .maintenance-updates/results y lo muestra en Gestión de datos. La actualización aplica código, migraciones y configuración base; no repuebla datos de negocio, no borra la base ni crea respaldos. Seed es una generación explícita pedida por el usuario.

Cambiar dir en el INI requiere ejecutar Iniciar.cmd para recrear la conexión de carpeta en los contenedores. Nunca se escribe en el origen. Los 14 adaptadores incluidos no equivalen a las 37/41 fuentes del inventario: las demás siguen pendientes hasta definir su transformación.

Si existe un único SuperAdmin activo, se protege automáticamente. Si hay varios, selecciona una vez la cuenta Danilo en Opciones avanzadas → Cuenta que debe conservarse al borrar. Se conserva esa identidad aunque otro SuperAdmin solicite el vaciado.


## v11.67.0

La importación incorpora actividades/hallazgos LB, componentes OE y recomendaciones WB. Usa trabajos por lotes con progreso y continuación. Consulta el README del paquete y docs/avances/AVANCE-Maintenance-APP-v11.67.0-2026-10-25.md. El auditor actualizado está disponible en RevisarDatos.cmd, en la raíz del proyecto.
