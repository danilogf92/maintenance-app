# v11.70.11 · Asesores y ficha editable

- Resolución de referencias de Asesor Comercial con el catálogo Ninox M y selección editable.
- Ficha de Equipos adaptable en General y Ubicación.

# v11.70.10 · Edición de equipos importados

- General y Ubicación editables con permiso de gestión.
- Asesor comercial y componente principal seleccionables desde General.

# v11.70.9 · Ficha General del equipo

- Ficha adaptable de consulta con estado del componente principal y asesor comercial.

# v11.70.8 · Estado del componente principal

- General muestra el estado de Q para el único componente principal vinculado al equipo.

# v11.70.7 · General del equipo y formulario de tickets

- Estado y asesor comercial en General, con importación automática de coincidencias verificables.
- Alta de tickets centrada en los datos principales, con opciones adicionales plegadas.

# v11.70.6 · Ubicación y creación de tickets

- Estado y asesor comercial disponibles desde Ubicación.
- Formulario de alta de tickets en una sola pantalla con confirmación explícita.

# v11.70.5 · Excel con fotografías

- Fotos incrustadas, encabezado fijo y formato de lectura para el Excel de componentes.

# v11.70.4 · Tabla adaptable y Excel

- Componentes con el estilo del listado de Equipos y disposición adaptable al ancho de la ficha.
- Descarga Excel por equipo desde la cabecera de la tabla.

# v11.70.3 · Visibilidad de la tabla de componentes

- La tabla de Mantenimiento conserva altura propia incluso si aún no hay componentes vinculados.

# v11.70.2 · Tabla de componentes

- Tabla al inicio de Mantenimiento con columnas visibles, fotos, conteo y referencias pendientes.

# v11.70.1 · Componentes de equipos

- Importación de Q desde Gestión de datos, con vínculo por ID Ninox y fotos verificadas.
- Tabla de componentes en la pestaña Mantenimiento de la ficha del equipo.

# v11.70.0 · Equipos y relaciones

- Ficha con pestañas Mantenimiento y Relaciones, historial de centros y clientes para cobro con fechas, destinos y referencias pendientes.
- Componentes y contactos vinculados por equipo, asesor asignable a un usuario activo y empresa prestadora desde la configuración institucional de marca.
- Carga acotada a equipos, clientes, centros e historiales mediante los lotes y el historial de operaciones existentes.

# v11.69.0 · 25 de octubre de 2026

- Corrección de la superposición de Pasos pendientes: acciones de texto separadas de la navegación por iconos.
- Protocolos con cabecera de conteos reales, columnas adaptadas, textos completos y ceros visibles.
- Conteo de adjuntos por protocolo y acción Todas las columnas.
- Ficha lateral de lectura con campos multilínea y ficha completa independiente con controles de búsqueda/expansión/impresión.
- Instrucciones, rangos, texto de informe, relaciones recibidas y archivos accesibles con sus permisos existentes.
- Pendientes buscables y agrupados por protocolo de origen; sin vínculos inventados.
- Navegación lateral compacta con apertura de una sección a la vez.
- Sin cambios de esquema ni procesos de importación; se conserva v11.68.1.

# v11.68.1 · 25 de octubre de 2026

- Centros médicos con nombre ausente o fuera de formato se cargan mediante etiqueta provisional por ID de origen.
- Contratos con identidad incompleta se cargan inactivos, señalando número/nombre provisional y conservando campos válidos.
- Trazabilidad cifrada completa, advertencias por campo, repetición idempotente y conservación de correcciones locales.
- CargarPendientes.cmd / data:import-pending inicia el flujo normal con el SuperAdmin activo protegido; impide operaciones simultáneas.
- Compatibilidad de las advertencias estructuradas con la carga antigua por paquetes de contratos.
- Mantiene LB/OE/WB, los lotes, la continuación y la interfaz de v11.68.0.

# v11.68.0 · 25 de octubre de 2026

- Renovación visual del panel admin en verde petróleo y menta; estilos limitados al panel administrativo.
- Inicio propio con accesos y conteos autorizados, estado real de la última operación para SuperAdmin.
- Menú agrupado, retorno a la aplicación, tablas y campos consistentes, modos claro/oscuro y reglas móviles.
- Formularios de usuarios por secciones, roles con cantidad de permisos, marca con logo y colores con muestras.
- Gestión de datos con tres tarjetas de acciones, barra de avance y estados del historial; conserva confirmaciones, descarga de resultados y reanudación.
- No modifica permisos, datos, procesos de importación ni esquema de BD. Instalador con un comando, sin respaldos automáticos.

# v11.67.0 · Detalle técnico e importación por lotes

- Importadores LB/OE/WB con vínculo explícito a bitácoras, payload cifrado y detección de conflictos.
- Componentes y recomendaciones visibles por servicio y en informes nuevos.
- Originales privados y vistas previas de fotografías.
- Trabajos de hasta 20 registros con checkpoint atómico, progreso y continuación.
- Preparación sin duplicar todos los adjuntos ni recorrer exportaciones completas/básicas.
- Auditor CMD actualizado e integrado en la raíz del proyecto.
- Actualizador con manifiesto alternativo incluido en files/MANIFEST.json, sin generar copias de datos.

# v11.66.2 · Seed directo

- Seed de datos crea fichas y relaciones de ejemplo directamente en la base.
- Claves SEED- estables, transacción única y resumen guardado con los cambios.
- Conserva fichas existentes, ediciones y el SuperAdmin protegido.
- Las nuevas ejecuciones no exportan un ZIP para aplicarlo después.
- Se retira la llamada automática a data:prepare del actualizador.
- Se conserva el historial y la reconstrucción explícita de paquetes anteriores.

# v11.66.1 — Generación de Seed y diagnóstico

- Excluir carpetas privadas de trabajo antes de recorrerlas.
- No seguir enlaces simbólicos; indicar disco y ruta en los errores del inventario.
- Registrar la excepción original y conservar el resumen de lectura si falla Seed.
- Mantener el actualizador de un comando, sin respaldos ni cargas automáticas de datos de negocio.

# v11.66.0 — Operaciones generales y resultados

- Tres botones principales: Importar datos, Borrar datos y Seed de datos, con ejecución en cola.
- Lectura directa de DataSanitized desde la carpeta de Windows conectada al contenedor en solo lectura.
- Importación ordenada con adaptadores existentes; fuentes no soportadas y rechazos visibles sin falsas cargas completas.
- Borrado transaccional según claves foráneas, conservando la cuenta protegida, su institución, Google y autorización base.
- Seeder cifrado con datos reales, migraciones, archivos e instalador; reconstrucción validada después del vaciado.
- Resumen y ZIP por operación; historial de actualizaciones con etapas, archivos y fallos.
- La actualización de código deja de importar datos de negocio automáticamente.
- Historial anterior conservado; nuevos resúmenes Markdown para cargas anteriores.

# v11.65.0 — Contratos importados y cobertura por confirmar

- Carga en cola de Contratos D y Equipos Asociados a Contrato DB desde la carpeta configurada.
- Contratos nuevos inactivos para revisión, número y nombre originales, cliente resuelto por ID de origen.
- Asociaciones separadas de las coberturas: meses y frecuencia por equipo confirmados explícitamente.
- Resumen de pendientes con cantidades actuales de la base de datos.
- Conflictos por cambios de origen y correspondencias contradictorias sin sobrescritura silenciosa.
- Se conserva el .gitignore corregido y el funcionamiento sin paginación.

## v11.49.0 — Logo y favicon del proyecto

Nueva identidad de Maintenance APP: marca M en azul, blanco y turquesa; versiones horizontales clara/oscura, iconos PNG y favicon ICO de varios tamaños. Integrado en portada, login, aplicación y Admin. Se respetan los logos corporativos configurados. No se alteran los logos capturados en los informes.

## v11.48.2 — Feedback del menú lateral

Catálogos de equipos muestra una flecha que gira al abrir o cerrar, submenús con sangría y guía visual, selección activa diferenciada y foco de teclado visible. Recuerda el estado del grupo por usuario en este navegador. Se conservan el menú compacto, móvil, tema oscuro y la corrección de navegación de v11.48.1.

## v11.48.1 — Navegación conserva la pestaña

Las flechas Primero, Anterior, Siguiente y Último conservan la pestaña seleccionada al cambiar de registro. Las relaciones se cargan para el registro de destino. Si una validación impide avanzar, se mantiene el registro actual. Abrir una ficha desde la tabla o crear un registro conserva el comportamiento de apertura habitual.

## v11.39.0 — Primer flujo operativo con seis entidades

- Clientes, equipos, tickets, servicios, actividades e informes técnicos en panel operativo Filament `/workspace`, integrado en el menú existente.
- Relaciones, validaciones, búsqueda, filtros, creación enlazada, lectura/edición y control de edición concurrente. Sin borrado de historial operativo.
- Roles: administración completa; técnicos con trabajo asignado y lectura de clientes/equipos; CEO de consulta. Control en consultas, acciones y archivos.
- Evidencias privadas (PNG/JPEG/WebP, 4 × 1 MiB por actividad), protegidas por servicio. Se impide asociar por ruta archivos ajenos.
- Informes borrador desde datos registrados y plantilla publicada o borrador actual. Copia cifrada de datos/diseño/logos/evidencias; revisión explícita al guardar. PDF siempre por cola, privado y temporal.
- No se modifican plantillas existentes, no se importan datos Ninox y no se generan respaldos automáticos. Pendientes enumerados en docs/PENDIENTES_ENTIDADES.md.

## v11.38.7 — Editor compacto y firma individual

- Columnas e ítems en una lista compacta. Un único panel de contenido y formato para el elemento seleccionado. La configuración completa queda plegada y conserva todas las opciones anteriores.
- Selección de columna/ítem desde la vista previa, con recuadro y validación de índices. Añadir/quitar columnas y añadir, quitar o mover ítems sin abrir repetidores anidados.
- Firma como bloque independiente y como ítem en cualquier columna (por ejemplo Información del servicio). Configura tamaño, posición, línea HEX, nombre, texto inferior y formato.
- Espacio para firma en papel; renderiza una imagen raster de la firma del informe cuando el contexto la proporciona. No guarda firmas reutilizables en plantillas ni implementa captura manuscrita en esta actualización.
- Conserva datos, versiones, colas y paginación. 124 pruebas / 461 comprobaciones.

## v11.38.6 — Alineación real de cada ítem

- Control guardado `item_alignment` por fila y valor predeterminado por columna: izquierda, centro, derecha o diseño anterior. Cada ítem puede heredar o sobrescribir la alineación de su columna.
- Etiqueta y valor se alinean como un conjunto sin celda de etiqueta de ancho fijo. Sangría por ítem de 0–30 mm, admite decimales.
- Conserva el diseño de las tablas anteriores hasta elegir una alineación. Los bloques nuevos empiezan a la izquierda.
- Valida valores y mantiene formato, variables, colores, cola y paginación.
- 116 pruebas / 420 comprobaciones aprobadas.

## v11.38.5 — Formato de columnas y datos

- Encabezados de tablas: fondo y letra HEX, fuente, puntos, alineación, negrita y cursiva. Formato propio por columna de datos.
- Cada columna admite de 1 a 30 datos con etiqueta + variable del sistema o texto manual. Formato independiente de etiquetas y valores.
- Herencia tabla → columna → dato. Los valores vacíos heredan; desactivar negrita prevalece sobre el formato superior.
- Tamaños en puntos reales (como Word), de 6 a 72, incluidos decimales. Fuentes disponibles: DejaVu Sans, Serif y Sans Mono.
- Todos los controles de color de aplicación y plantillas usan HEX #RRGGBB explícito y validación del servidor.
- Conserva plantillas, datos, cola y continuación automática. 111 pruebas / 398 comprobaciones; navegador y PDF real verificados.

## v11.38.4 — Separadores y datos en columnas

- Retirado el aviso «PRUEBA · DATOS DE EJEMPLO · NO EMITIDO» del informe y de la vista previa.
- Nuevo bloque «Título / separador»: franja con texto, fondo, color de letra, alineación y tamaño en puntos.
- Nuevo bloque «Datos en columnas»: una a tres columnas con títulos independientes, etiquetas y datos automáticos o texto manual; diseño sin bordes como la referencia.
- Controles independientes para mostrar/ocultar título del bloque, títulos de columnas y etiquetas de campos; repetición de encabezados al continuar la tabla.
- Se conservan anchos de fotografía y numeración aunque se oculten los encabezados.
- La vista desplaza la selección a una posición visible después de actualizarse.
- Plantillas existentes conservadas sin alterar su diseño automáticamente.
- 105 pruebas y 378 comprobaciones aprobadas; tabla de 24 datos extensos continuada en tres páginas sin perder valores.

## v11.38.3 — Editor con selección visual y paneles plegables

- Menú lateral de Filament colapsable; se inicia compacto al abrir el editor y se puede desplegar.
- Botones para ocultar y volver a mostrar Bloques, Propiedades y Vista previa; la vista utiliza el espacio disponible.
- Grupos de propiedades plegados: información/distribución, repetición, columnas del encabezado, logos, variables, fotografías y contenido de texto.
- Selección directa de bloques, columnas y líneas del encabezado en la vista previa, con recuadro azul e indicador «Editando».
- Controles rápidos para texto, tamaño, color, negrita y variable de la línea seleccionada; fuente opcional por bloque.
- Puente de selección aislado dentro de iframe sandbox; acepta mensajes solamente del iframe del editor y valida la selección en servidor.
- Los recuadros y scripts del editor no forman parte del PDF.
- 100 pruebas / 357 comprobaciones aprobadas; comprobación en navegador de escritorio y móvil.

## v11.38.2 — Encabezado configurable y permisos de PDF

- Tres columnas de encabezado con ancho, alineación, logo de origen y bordes propios.
- Líneas manuales o variables con color, tamaño y negrita; se guardan en la plantilla.
- Logo de empresa desde configuración; logo de fabricante desde datos del equipo o guardado una vez en la plantilla.
- Encabezado completo opcional en todas las páginas; textos escapados y estilos validados.
- Adaptación compatible de plantillas anteriores, manteniendo textos, variables y logos personalizados.
- Cola y limpieza ejecutadas como www-data; reparación de propietarios al iniciar la aplicación.
- 96 pruebas y 341 comprobaciones aprobadas. PDF real con encabezado en ocho páginas.

## v11.38.1 - Corrección de construcción Docker

- Paquete Debian correcto: weasyprint.
- Prueba de importación y renderizado PDF durante la construcción.
- Instalador compatible con actualización v11.38 parcialmente aplicada.

## v11.38 - Plantillas PDF con colas

- Editor de tres paneles integrado en Filament, bloques, variables, logos y estilos.
- Creación, duplicación, guardado y publicación de versiones de plantillas.
- PDF de prueba con datos de ejemplo e institución seleccionable; siempre en cola.
- Paginación automática de tablas/fotos y repetición de encabezados.
- Copia cifrada de datos/diseño, archivos temporales privados y limpieza automática.
- Trabajador y programador Docker, documentación y pruebas.

# Cambios

## v0.1.0 — 2026-10-09

- Plantilla independiente extraída del patrón de usuarios de projectsIA.
- Institución obligatoria, varias asignaciones de rol, cargo y datos personales.
- Ingreso normal y panel Filament con autorización en servidor.
- SuperAdmin inicial, protección de privilegios y marca global.
- Docker local, instalador Windows con destino nuevo, manual y fases.
- Cursos y demás alcance de capacitación pendientes según el plan.
- Actualizaciones de seguridad en dependencias sin cambiar las versiones principales.
