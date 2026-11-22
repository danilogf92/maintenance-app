# Avance · Maintenance APP v11.68.0

Fecha: 25 de octubre de 2026. Objetivo: hacer la administración más clara y agradable de usar.

## Experiencia

La portada reemplaza el widget genérico de cuenta por accesos directos autorizados. El saludo usa el usuario autenticado. Los indicadores consultan usuarios activos, roles y plantillas solo si la cuenta puede gestionar esas secciones. El resumen de operaciones solo aparece a SuperAdmin. Una cuenta sin secciones ve una explicación y un enlace para volver a la aplicación.

El menú conserva los controles nativos para abrir/cerrar y agrupa Configuración, Usuarios y acceso, Organizaciones y Documentos. Gestión de datos conserva sus tres acciones y el borrado sigue requiriendo su confirmación. El avance muestra registros procesados frente al total conocido, sin estimar tiempos ficticios.

La paleta administrativa es independiente del color operativo. Se conserva el logo configurado y el control de tema de Filament. Las consultas y las acciones siguen aplicando sus permisos previos; ocultar una tarjeta no sustituye la autorización del servidor.

## Dónde modificar

| Archivo | Responsabilidad |
| --- | --- |
| config/identity.php | Color primario del admin. |
| app/Providers/Filament/AdminPanelProvider.php | Menú, portada, ancho y hooks exclusivos de admin. |
| app/Filament/Pages/AdminDashboard.php | Página de inicio. |
| app/Filament/Support/AdminOverview.php | Accesos, autorización y conteos reales. |
| resources/views/filament/pages/admin-dashboard.blade.php | Distribución de portada y mensajes. |
| public/css/pages/admin-identity.css | Fondo, navegación, tablas, campos, ventanas y variables de tema. |
| public/css/pages/admin-dashboard.css | Tarjetas y portada. |
| public/css/pages/admin-data.css | Presentación de gestión de datos. |
| app/Modules/DataManagement/UI/Views/operation-actions.blade.php | Tarjetas de las tres acciones. |
| app/Modules/DataManagement/UI/Views/operations.blade.php | Historial, estados, avance y resultados. |
| app/Filament/Resources/Users/UserResource.php | Secciones del formulario de usuarios. |

Los estilos admin se cargan mediante su proveedor, sin aplicarlos al espacio operativo ni al portal. Los CSS compartidos anteriores de datos permanecen para compatibilidad. No se instala ninguna dependencia de frontend ni se necesita Node para desplegar.

## Límites y comprobaciones

50 pruebas y 224 aserciones pasaron con PHP 8.3 y SQLite: inicio y accesos por permisos, listados, creación/edición de formularios, identidad, gestión de datos, operaciones, seguridad de usuarios, acceso operativo y plantillas. Caché de vistas/rutas y sintaxis se verifican al empaquetar. Archivos propios modificados y nuevos por debajo de 300 líneas.

La validación visual automatizada no pudo completarse: el navegador local no pudo iniciarse por una restricción del entorno y el navegador remoto no tiene acceso al servidor local. Móvil, escritorio, oscuro, plegado del menú y Windows/Docker Desktop requieren comprobación visual en la instalación del usuario. No se afirma que esa revisión se haya realizado.

## Datos y actualización

Sin migraciones nuevas, sin borrado y sin respaldos automáticos. Se conserva todo v11.67.0. No se amplía el alcance de fuentes migradas con este cambio. Los puntos de continuación se validan por versión como antes; para continuar un punto de otra versión se inicia una importación nueva que reconoce el origen ya cargado.
