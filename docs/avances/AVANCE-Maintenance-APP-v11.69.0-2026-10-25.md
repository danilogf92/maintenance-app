# Avance v11.69.0 · 25 de octubre de 2026

## Problema y resultado

La barra compartida aplicaba dimensiones fijas de icono a Pasos pendientes. Su texto salía del botón y se superponía a imprimir y a las flechas. Ahora las acciones de texto tienen una zona independiente que puede cambiar de fila. Las flechas conservan sus dimensiones y su navegación por los registros de la vista.

Protocolos presenta todos sus campos de tabla, incluyendo pasos y adjuntos, con textos en varias líneas, ceros explícitos y estados diferenciados. Se respetan las columnas guardadas por cada usuario; Todas las columnas hace visibles las ocho. En móvil las filas muestran etiquetas de campo. La ficha lateral utiliza bloques de texto de solo lectura, evitando recortes de campos input de una sola línea.

Abrir ficha completa lleva a una página autorizada con nombre, código, versión, tipo, marca/modelo, estado, conteos, descripción íntegra, todos los pasos y sus archivos. Los pasos aparecen expandidos allí. Se pueden buscar, expandir y contraer, abrir sus adjuntos originales e imprimir. Las relaciones se presentan como datos recibidos; no se afirma que el texto de modelo sea una asociación confirmada.

## Pendientes de origen

En la fuente de protocolos incluida se verificaron 23 pasos sin protocolo: 8 sin referencia, 10 con protocolo 113 y 5 con protocolo 114. Los protocolos 113 y 114 no aparecen en ese conjunto. Los pendientes se agrupan por referencia y conservan el detalle. No se modifican padres ni se crean protocolos para forzar conteos completos.

## Arquitectura y seguridad

Se conserva Laravel, Livewire y la estructura modular. La nueva ruta GET /operations/maintenance-protocols/{protocol}/ficha usa la misma autorización maintenance_protocols.view que la lista; aplica el middleware de autenticación y la protección de cuentas activas existente. Los registros inexistentes responden 404 y la falta de permiso responde 403. Los textos recibidos se escapan en Blade y las imágenes/documentos usan el controlador privado ya autorizado. No se publica el payload cifrado ni se agregan permisos o roles.

No hay migraciones nuevas ni escrituras en datos de negocio. Las únicas preferencias que pueden cambiar son las de columnas al solicitarlo el usuario. El flujo de importación y sus versiones siguen iguales: finalizar las operaciones antes de instalar, porque el instalador detiene servicios y un punto de continuación de otra versión requiere revisión.

## Dónde modificar

| Archivo | Función |
| --- | --- |
| resources/views/components/record-editor/workspace-navigation.blade.php | Separación de acciones de texto y flechas. |
| public/css/pages/operations-workspace.css | Distribución de herramientas y menú lateral. |
| resources/views/components/layouts/nav-group.blade.php | Acordeón del menú. |
| app/Modules/MaintenanceProtocols/UI/Views | Tabla, ficha, pasos y pendientes. |
| public/css/pages/maintenance-protocols.css | Estilos de lectura, tabla, móvil e impresión. |
| app/Modules/MaintenanceProtocols/Queries/ProtocolQuery.php | Búsqueda y carga de pasos/archivos. |
| app/Modules/MaintenanceProtocols/Queries/ProtocolText.php | Presentación segura de ceros, booleanos y listas. |
| app/Modules/MaintenanceProtocols/UI/Controllers/ProtocolSheetController.php | Ficha completa de solo lectura. |
| app/Modules/MaintenanceProtocols/Configuration/Columns.php | Campos disponibles de tabla. |
| app/Modules/MaintenanceProtocols/Configuration/TableColumns.php | Anchos y filtros numéricos. |
| tests/Feature/ProtocolPresentationTest.php | Lectura completa, estructura de herramientas, permisos y búsqueda. |

Los CSS se sirven directamente, sin recompilar frontend. El CSS específico de protocolos se carga solo en las rutas de lista/ficha para no afectar la impresión de otros módulos.

## Comprobaciones y límites

50 pruebas y 301 aserciones correctas, incluyendo regresión de protocolos, navegación, acceso operativo, servicios, equipos, clientes e identidad. Incluyen textos largos completos, rango y paso cero, listas de modelos, adjuntos, búsqueda por texto de paso, pendientes, permisos y 404. Se repitieron las pruebas afectadas tras los últimos ajustes y pasaron; no se suman como pruebas distintas. Se validan cachés, sintaxis y límite de 300 líneas al empaquetar.

No se pudo completar inspección visual en navegador desde este entorno. Las reglas de escritorio/móvil/oscuro y la impresión necesitan comprobarse visualmente en la instalación. No se ejecutó PowerShell ni Docker Desktop aquí. El instalador conserva un comando y no genera respaldos automáticos. Respaldos configurables siguen en diseño; esta versión no añade MFA, integraciones ni autenticación nueva.
