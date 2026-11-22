# Maintenance APP — Avance del proyecto para el cliente

**Proyecto:** plataforma de mantenimiento de equipos de Corpomédica  
**Preparado por:** Danilo-Tech  
**Fecha:** 24 de octubre de 2026  
**Formato:** explicación sencilla para una reunión de 40 minutos, con diagramas y detalle técnico de consulta.

## Cómo utilizar este documento

La primera parte sirve para presentar el avance al cliente. Cada tema incluye un texto sugerido, un ejemplo y una actividad para completar el tiempo previsto. No es necesario leer las tablas ni los nombres de las entidades en inglés. El anexo conserva el informe técnico original, con sus diagramas de entidades recoloreados.

**Base de la información:** el anexo revisa el código de la versión 11.65.0. Se añade una nota separada sobre la gestión de datos informada en la entrega 11.66.0; no se presenta como una nueva revisión de todo su código. La instalación y los resultados reales de importación siguen sujetos a comprobación en el entorno del cliente.

**Mensaje principal para la reunión:** ya existe la estructura central para administrar equipos y registrar su mantenimiento. El siguiente trabajo consiste en completar y revisar la información migrada, cerrar las funciones pendientes y comprobar el funcionamiento con los usuarios.

## Agenda de 40 minutos

| Minutos | Tema | Explicación | Recorrido, ejemplo o preguntas |
| --- | --- | --- | --- |
| 00–03 | 1. Qué estamos construyendo | 2 min | 1 min |
| 03–08 | 2. Cómo se organiza la información | 2 min | 3 min |
| 08–15 | 3. Cómo funciona una atención técnica | 3 min | 4 min |
| 15–21 | 4. Contratos y mantenimiento programado | 3 min | 3 min |
| 21–26 | 5. Usuarios, acceso y seguridad | 3 min | 2 min |
| 26–31 | 6. Traslado de datos desde Ninox | 3 min | 2 min |
| 31–36 | 7. Qué está realizado y qué falta | 2 min | 3 min |
| 36–40 | 8. Acuerdos y preguntas finales | 1 min | 3 min |
| **Total** | | **19 min** | **21 min** |

Los tiempos incluyen mostrar los gráficos, recorrer un ejemplo y escuchar al cliente. Leer únicamente los párrafos llevará menos de 40 minutos. Si la aplicación no está disponible, el recorrido se realiza con los diagramas y un caso hipotético, aclarando que no es una demostración de datos reales.

## 1. Qué estamos construyendo · 00–03 minutos

**Explicación sugerida**

“Estamos construyendo una plataforma para organizar la información de los equipos de Corpomédica y dar seguimiento a su mantenimiento. Queremos que la empresa pueda consultar un equipo y entender su historia: quién es su propietario, dónde está, qué atenciones ha recibido y cuáles están pendientes.

El proyecto parte de la información que actualmente se maneja en Ninox. Trasladarla implica conservar sus relaciones: un servicio debe quedar asociado al equipo correcto y un contrato debe mostrar los equipos que realmente cubre.

Ya se ha desarrollado una parte importante de la estructura central. Todavía debemos completar información, resolver referencias del origen y terminar funciones específicas. Durante esta presentación veremos lo disponible y lo que falta cerrar, de manera separada.”

**Ejemplo para conversar:** escoger un equipo conocido por el cliente y preguntar qué información necesita encontrar al abrir su ficha. Utilizar ese mismo equipo durante toda la reunión, sin inventar que sus datos ya están cargados.

**Idea que debe quedar clara:** el objetivo es tener una historia ordenada y consultable de cada equipo.

## 2. Cómo se organiza la información · 03–08 minutos

**Explicación sugerida**

“El sistema distingue al cliente, al centro médico y al equipo. El cliente representa a la organización o persona relacionada comercialmente. El centro médico permite identificar dónde se encuentra o se utiliza el equipo. Los contactos son las personas con quienes se coordina la atención.

Esta separación ayuda cuando un cliente tiene varios centros o cuando un equipo cambia de ubicación o propietario. Podemos conservar el cambio como parte de su historia, en lugar de perder la referencia anterior.

También organizamos los equipos por fabricante, marca y modelo. Esto permite reconocer equipos similares y relacionar su información técnica. La ficha del equipo es el punto desde el cual se consulta la información que le corresponde.

La estructura está desarrollada, pero algunos vínculos recibidos de Ninox todavía requieren revisión. Cuando el origen no permite identificar una relación con seguridad, debe quedar pendiente para confirmación.”

**Diagrama para mostrar**

```mermaid
flowchart TB
    cliente["Cliente"] --> equipo["Ficha del equipo"]
    centro["Centro médico"] --> equipo
    catalogo["Fabricante, marca y modelo"] --> equipo
    equipo --> propietarios["Historial de propietarios"]
    equipo --> ubicaciones["Historial de ubicaciones"]
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D
    class cliente,centro,catalogo,equipo,propietarios,ubicaciones realizado
```

**Recorrido de 3 minutos:** señalar cliente, ubicación y modelo del equipo elegido. Explicar un cambio hipotético de ubicación y la utilidad de conservar la historia. Si se muestra la aplicación, revisar una ficha disponible sin modificar registros.

**Pregunta al cliente:** “¿Quién debería confirmar los casos en que el propietario o la ubicación recibidos no estén claros?”

## 3. Cómo funciona una atención técnica · 08–15 minutos

**Explicación sugerida**

“Una atención comienza cuando existe una necesidad relacionada con un equipo. Esa solicitud se registra como un ticket: qué ocurre, a qué equipo corresponde y quién está involucrado.

El servicio registra el trabajo realizado. Aquí se identifica la atención técnica y se documentan las actividades y los hallazgos. Esto permite distinguir entre recibir una solicitud y haber ejecutado el trabajo.

Cuando corresponde utilizar un protocolo, el técnico dispone de una secuencia de revisión. La aplicación conserva el contexto del protocolo aplicado para que el historial no dependa únicamente de la versión más reciente de una lista.

Con la información del servicio se prepara el informe técnico. Las plantillas permiten organizar su presentación y la generación se procesa en segundo plano. Debemos revisar con ustedes el formato final y la información que necesitan recibir.

El flujo principal ya existe. La carga completa de las actividades y documentos históricos, así como el circuito de firmas, todavía tiene trabajo pendiente.”

**Diagrama para mostrar**

```mermaid
flowchart TB
    equipo["Equipo"] --> ticket["Solicitud de atención"]
    ticket --> servicio["Servicio técnico"]
    protocolo["Protocolo de revisión"] --> servicio
    servicio --> actividades["Actividades y hallazgos"]
    servicio --> informe["Informe técnico"]
    servicio -.-> firma["Firma nueva por atención"]
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12
    class equipo,ticket,servicio,protocolo,actividades,informe realizado
    class firma pendiente
```

**Recorrido de 4 minutos:** utilizar el ejemplo “el equipo requiere revisión”. Identificar la solicitud, explicar dónde se registraría el trabajo y mostrar cómo se llegaría al informe. Si no hay un caso completo disponible en la aplicación, recorrer el gráfico sin presentar el ejemplo como una atención ya registrada.

**Puntos para confirmar:** qué información es indispensable en el informe, quién revisa su contenido y quién debe firmar. Cada firma debe realizarse nuevamente para la atención correspondiente; no se reutilizará una firma anterior.

## 4. Contratos y mantenimiento programado · 15–21 minutos

**Explicación sugerida**

“El contrato permite identificar un compromiso de mantenimiento. Dentro de un mismo contrato pueden existir equipos con diferentes fechas de cobertura o frecuencias de atención. Por eso revisamos las condiciones de cada equipo.

El sistema distingue la asociación recibida de Ninox de una cobertura confirmada. Encontrar un equipo mencionado en un contrato no basta para asumir que hoy tiene una obligación vigente. Primero debemos confirmar sus condiciones.

Una vez definidas las condiciones, el plan permite organizar las visitas previstas. Una visita programada representa una tarea que debemos atender. Para acreditar su cumplimiento debe existir el servicio completado que le corresponde.

Ya están desarrollados los contratos, las coberturas y la planificación nativa. Falta revisar los datos reales y adaptar el cronograma histórico de Ninox, porque sus fechas y estados deben interpretarse correctamente antes de incorporarlos.”

**Diagrama para mostrar**

```mermaid
flowchart TB
    contrato["Contrato"] --> cobertura["Cobertura confirmada por equipo"]
    equipo["Equipo"] --> cobertura
    cobertura --> plan["Plan de mantenimiento"]
    plan --> visita["Visita prevista"]
    visita --> ticket["Solicitud de atención"]
    ticket --> servicio["Servicio que acredita cumplimiento"]
    historico["Cronograma histórico de Ninox"] -.-> visita
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12
    class contrato,cobertura,equipo,plan,visita,ticket,servicio realizado
    class historico pendiente
```

**Recorrido de 3 minutos:** imaginar dos equipos de un mismo contrato con condiciones diferentes. Explicar que cada uno debe conservar sus fechas y frecuencia. Preguntar quién puede validar esa información y cómo se reconoce actualmente una visita cumplida.

## 5. Usuarios, acceso y seguridad · 21–26 minutos

**Explicación sugerida**

“Cada persona debe ingresar con su propia cuenta y acceder a las funciones autorizadas para su trabajo. Un técnico necesita registrar una atención; un administrador organiza la operación; la dirección necesita consultar la información para supervisar.

Ya existen el acceso con correo y contraseña y los controles de roles y permisos. También está desarrollada la vinculación con Google, aunque requiere configurar y probar las credenciales de la instalación.

Quedan pendientes funciones importantes: el segundo factor propio de la aplicación, la recuperación autónoma de contraseña y el procedimiento para recuperar una cuenta si se pierde el medio de acceso. No las presentamos como terminadas.

Los respaldos configurables también están en diseño. Debemos acordar su frecuencia, dónde se conservarán y durante cuánto tiempo. Para cerrar esta función se necesita probar que una copia puede restaurarse. Esta planificación de respaldos es independiente del actualizador del sistema, que no debe generar copias automáticas.”

| Perfil | Explicación sencilla | Límite principal |
| --- | --- | --- |
| SuperAdmin | Responsable general de la plataforma y su configuración. | El módulo de respaldos todavía no está implementado. |
| Administrador | Organiza la operación y los módulos autorizados. | Sus permisos se asignan expresamente. |
| Técnico / Engineer | Atiende trabajos y registra la evidencia permitida. | Accede según el alcance autorizado. |
| CEO / Dirección | Consulta la operación para supervisar. | No implica que ya exista un tablero ejecutivo completo. |

**Conversación de 2 minutos:** confirmar quiénes representarían estos perfiles. Recoger las necesidades de acceso y respaldo; las decisiones pendientes se registran como acuerdos, sin anunciarlas como funciones ya disponibles.

## 6. Traslado de datos desde Ninox · 26–31 minutos

**Explicación sugerida**

“La migración se realiza por grupos de información y conserva referencias del origen para poder revisar los resultados. Algunos registros pueden cargarse correctamente y otros necesitar una corrección o una confirmación.

Por ejemplo, si recibimos un equipo cuya referencia de cliente no puede resolverse, necesitamos identificar el problema antes de asignarlo. El resumen de la importación debe ayudar a saber qué ocurrió y qué debemos revisar.

La entrega 11.66.0 informó tres acciones generales: importar datos, borrar datos y generar datos de prueba o seed. Importar toma la información del origen configurado. Borrar reinicia los datos contemplados por la acción y conserva el usuario Danilo SuperAdmin. Seed permite preparar datos conforme a la estructura desarrollada. Son operaciones administrativas que deben utilizarse con conocimiento de su efecto.

También se informaron resúmenes, historial y archivos de errores para revisar cada ejecución. Esto debe comprobarse en la instalación. Que el botón exista no significa que todas las fuentes ya tengan un adaptador de importación terminado.”

| Acción informada en 11.66.0 | Para qué sirve |
| --- | --- |
| Importar datos | Cargar desde el origen y revisar el resultado. |
| Borrar datos | Reiniciar los datos de la acción conservando Danilo SuperAdmin. |
| Seed de datos | Preparar datos de prueba conforme a la estructura disponible. |
| Historial y resumen | Identificar resultados, errores y trabajo pendiente de cada ejecución. |

**Recorrido de 2 minutos:** mostrar un resultado real de importación si está disponible. Si no lo está, explicar qué se revisará: creados, existentes, actualizados, rechazados y conflictos, según lo que registre cada importador. No inventar cantidades.

**Límite de esta actualización:** la información sobre 11.66.0 procede de la entrega comunicada en el proyecto. El anexo técnico conserva su corte 11.65.0 y, por tanto, describe esas acciones como pendientes en aquel momento.

## 7. Qué está realizado y qué falta · 31–36 minutos

**Explicación sugerida**

“Los diagramas distinguen la estructura disponible de los componentes que falta desarrollar. Verde significa que la entidad o función representada existe en el código revisado. Naranja significa que está pendiente. En ambos casos tenemos que distinguir el desarrollo de la instalación, la carga de datos y la aceptación del usuario.

Ya contamos con la estructura principal para clientes, centros, equipos, atención técnica, protocolos, informes, contratos y planificación. El trabajo pendiente incluye información histórica, relaciones sin resolver y módulos específicos.

No presentaremos un porcentaje global hasta tener una lista de entregables y criterios de aceptación que permita medirlo. La forma más útil de revisar el avance es comprobar qué recorrido puede completar un usuario y qué resultado obtiene.”

| Área | Avance disponible | Qué falta cerrar |
| --- | --- | --- |
| Clientes, centros y equipos | Fichas y relaciones principales. | Conciliar datos y referencias del origen. |
| Atención técnica | Solicitudes, servicios, actividades y protocolos. | Completar evidencia histórica y validar recorridos. |
| Informes | Plantillas, versiones y generación de PDF. | Aceptación del formato y circuito de firmas. |
| Contratos y planificación | Coberturas por equipo, planes y visitas. | Confirmar condiciones e importar el cronograma histórico. |
| Contactos | Personas y vínculos con clientes o centros. | Completar importación y relación directa con equipos. |
| Repuestos | Fuentes identificadas para revisión. | Modelo y flujo completo de repuestos instalados. |
| Documentación de equipos | Existen documentos asociados a servicios. | Gestión integral de documentos por equipo/modelo. |
| Seguridad y continuidad | Usuarios, permisos y vinculación con Google. | Recuperación, MFA y respaldos configurables. |

**Diagrama de ampliaciones pendientes**

```mermaid
flowchart TB
    equipo["Ficha del equipo"] -.-> documentos["Documentación integral del equipo"]
    equipo -.-> repuestos["Repuestos instalados"]
    servicio["Servicio técnico"] -.-> repuestos
    servicio -.-> firmas["Firmas de la atención"]
    equipo -.-> contactos["Contactos directos del equipo"]
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12
    class equipo,servicio realizado
    class documentos,repuestos,firmas,contactos pendiente
```

**Conversación de 3 minutos:** revisar los pendientes que más afectan la operación del cliente. Consultar la sección 7 del anexo únicamente si alguien pide ver las entidades reales; no leer sus nombres uno por uno durante la presentación.

## 8. Acuerdos y preguntas finales · 36–40 minutos

**Cierre sugerido**

“La estructura central ya permite organizar el ciclo del equipo y su atención técnica. El siguiente paso es verificar la entrega instalada, revisar los resultados de las cargas y completar los pendientes con responsables definidos. Para avanzar necesitamos confirmar la información de negocio y los criterios con los que ustedes aceptarán cada recorrido.”

Dedicar el último minuto de explicación a proponer estos acuerdos y utilizar los tres restantes para preguntas. Las fechas se fijan durante la reunión; no constituyen nuevos compromisos contractuales por aparecer en esta guía.

| Acuerdo por registrar | Responsable | Fecha acordada |
| --- | --- | --- |
| Confirmar versión instalada y resultados de carga. | Por definir | Por definir |
| Revisar propietarios, ubicaciones y contactos pendientes. | Por definir | Por definir |
| Confirmar coberturas y condiciones por equipo. | Por definir | Por definir |
| Revisar y aceptar un ejemplo de informe técnico. | Por definir | Por definir |
| Definir prioridades de funciones pendientes y responsables de validación. | Por definir | Por definir |

## Respuestas sencillas a preguntas frecuentes

**¿Ya está terminado el sistema?** La estructura principal está desarrollada. Todavía quedan funciones, datos y validaciones por cerrar antes de considerar terminado el alcance.

**¿Todo lo que está en Ninox ya se trasladó?** No se puede afirmarlo. Hay importadores disponibles y fuentes pendientes. Debemos revisar los resultados reales de cada carga.

**¿Por qué un equipo aparece en verde si le faltan datos?** El verde indica que existe su estructura en el sistema. La revisión de la información es un trabajo adicional que se reporta por separado.

**¿Google ya funciona en nuestra instalación?** La integración existe; su funcionamiento depende de configurar y probar esa instalación.

**¿Los respaldos ya se ejecutan solos?** No. La programación y la restauración siguen pendientes de desarrollo y prueba.

**¿La firma ya está lista?** El circuito completo está pendiente. La firma deberá ser nueva e independiente para cada ocasión.

**¿Qué necesitamos del cliente ahora?** Personas responsables de confirmar los datos, las condiciones de los contratos y el formato de los informes, además de participar en la validación de los recorridos reales.

---

## Material de consulta técnica

El contenido siguiente conserva la base técnica del informe v11.65.0. Se actualizaron los colores de los diagramas de entidades a verde y naranja. Los diagramas de arquitectura y de procesos conservan sus convenciones propias y no representan porcentajes de avance. La nota de 11.66.0 anterior es una actualización separada de lo comunicado en esa entrega.

# Anexo técnico — Informe de avance v11.65.0

**Versión documentada:** 11.65.0  
**Fecha de corte:** 24 de octubre de 2026  
**Proyecto:** plataforma de mantenimiento de equipos de Corpomédica  
**Desarrollo:** Danilo-Tech  
**Tipo de documento:** informe versionado de avance, arquitectura, seguridad y modelo de datos  
**Base de revisión:** código del bundle `maintenance-app-bundle-v11.65.0.zip`, migraciones, configuración, rutas, acciones y pruebas de esa entrega.

> **Alcance del estado reportado.** «Implementado» significa que existe en el código revisado. No acredita que la última actualización esté instalada en la PC o servidor, que las credenciales externas estén configuradas ni que todos los datos reales estén importados. Este informe no accede a la base de datos productiva.

## Contenido

1. [Resumen ejecutivo y criterios de avance](#1-resumen-ejecutivo-y-criterios-de-avance)
2. [Arquitectura utilizada](#2-arquitectura-utilizada)
3. [Seguridad, autenticación y recuperación](#3-seguridad-autenticación-y-recuperación)
4. [Roles, funciones y alcance de acceso](#4-roles-funciones-y-alcance-de-acceso)
5. [Respaldos configurables: diseño pendiente](#5-respaldos-configurables-diseño-pendiente)
6. [Base de datos objetivo](#6-base-de-datos-objetivo)
7. [Base de datos actual: entidades y gráficos](#7-base-de-datos-actual-entidades-y-gráficos)
8. [Migración, calidad y trazabilidad de datos](#8-migración-calidad-y-trazabilidad-de-datos)
9. [Avance funcional por módulo](#9-avance-funcional-por-módulo)
10. [Validación y límites de la evidencia](#10-validación-y-límites-de-la-evidencia)
11. [Pendientes y próximos hitos](#11-pendientes-y-próximos-hitos)
12. [Cómo mantener el informe en cada entrega](#12-cómo-mantener-el-informe-en-cada-entrega)
13. [Fuentes técnicas revisadas](#13-fuentes-técnicas-revisadas)

## 1. Resumen ejecutivo y criterios de avance

El proyecto cuenta con una aplicación modular para administrar clientes, instituciones, usuarios, equipos, tickets, servicios, actividades, informes técnicos, protocolos, contratos y planificación de mantenimiento. La operación normal y la administración tienen accesos y permisos diferenciados.

La versión 11.65.0 conecta los contratos y sus equipos asociados con el flujo operativo existente. La importación conserva la asociación original, pero exige confirmar la vigencia de cada equipo antes de crear una cobertura y sus planes. Así se evita convertir una duración ambigua o una referencia histórica en una obligación contractual inventada.

### 1.1 Leyenda de estados

| Estado | Significado en este informe |
| --- | --- |
| **Implementado en código** | Existen estructura y comportamiento verificables en los archivos revisados. |
| **Implementado; requiere configuración** | El código está disponible, pero depende de credenciales, infraestructura o parámetros del entorno. |
| **Parcial / por conciliar** | Existe una parte del módulo o la carga, pero faltan datos, relaciones o validación de negocio. |
| **En diseño** | Se describe el objetivo y su funcionamiento esperado; todavía no se ha desarrollado. |
| **Pendiente** | Falta implementar o validar el alcance antes de considerarlo terminado. |

### 1.2 Estado principal

| Área | Estado al corte | Evidencia o límite principal |
| --- | --- | --- |
| Arquitectura Laravel modular | Implementado en código | Módulos con configuración, acciones, consultas, modelos y vistas. |
| Acceso por correo y contraseña | Implementado en código | Autenticación, usuario activo, límite de intentos y renovación de sesión. |
| Acceso con Google | Implementado; requiere configuración | OAuth con vinculación previa, correo verificado, `state` y PKCE. |
| Roles y permisos | Implementado en código | Roles, permisos por módulo y controles en servidor. |
| MFA propio de la aplicación | Pendiente | No se encontró inscripción, desafío ni códigos de recuperación. |
| Recuperación autónoma de contraseña | Pendiente | Existe tabla y configuración base del framework; falta el flujo público completo. |
| Recuperación de cuenta | En diseño | Falta un procedimiento verificable para pérdida de factores o medios de acceso. |
| Respaldos configurables | En diseño | Sin programación, administración ni restauración implementadas. |
| Operación de mantenimiento | Implementado en código | Equipo → ticket → servicio → actividades e informe. |
| Contratos, coberturas y calendario | Implementado en código | Vigencia por equipo y cumplimiento asociado a servicios completados. |
| Importación de contratos D/DB | Implementado en código | Cola, asociaciones por confirmar y resultados descargables. |
| Conciliación integral de datos | Parcial / por conciliar | Contactos, cronograma histórico, documentos y otras fuentes siguen pendientes. |
| Validación en la instalación del usuario | Por verificar | La evidencia de desarrollo no sustituye una comprobación en su entorno. |

No se presenta un porcentaje global de avance: falta fijar una línea base de requisitos con peso y criterios de aceptación. Contar pantallas o tablas no equivale a medir la terminación del proyecto.

## 2. Arquitectura utilizada

### 2.1 Enfoque

Se utiliza un **monolito modular**: una aplicación Laravel organiza el negocio en módulos, comparte una base relacional y separa tareas largas mediante procesos de cola. Los workers no son microservicios de negocio independientes; ejecutan trabajos de la misma aplicación.

La interfaz operativa se desarrolla con Livewire y vistas Blade. Filament proporciona el panel administrativo y componentes de administración. Esta combinación permite mantener reglas y permisos en el servidor mientras la interfaz actualiza formularios y resultados sin recargar toda la página.

### 2.2 Tecnologías verificadas

Las versiones exactas de las dependencias PHP corresponden al archivo `composer.lock`, no a una inspección de paquetes instalados en producción.

| Componente | Tecnología / versión revisada | Función |
| --- | --- | --- |
| Lenguaje del backend | PHP 8.3 en la imagen Docker | Ejecutar Laravel y los workers. |
| Framework | Laravel `v12.69.3` | Rutas, reglas, autorización, persistencia, sesiones y colas. |
| Interfaz reactiva | Livewire `v3.8.10` | Edición, selección, validación y actualización de la interfaz. |
| Administración | Filament `v4.15.1` | Panel `/admin`, recursos y gestión administrativa. |
| Roles y permisos | Spatie Laravel Permission `8.3.0` | Asignaciones, permisos efectivos y controles de acceso. |
| Identidad Google | Laravel Socialite `v5.31.0` | Integración OAuth con Google. |
| Base de datos prevista en Compose | MariaDB `11.4` | Persistencia relacional de negocio y soporte de colas. |
| Servidor web | Nginx `1.28-alpine` | Publicar la aplicación y servir recursos. |
| Infraestructura local | Docker Compose | Servicios, redes y volúmenes de la instalación. |
| Interfaz y compilación | Blade, Alpine.js, Tailwind CSS y Vite | Plantillas, interacción y recursos CSS/JS. |
| Generador PDF | WeasyPrint, ejecutado mediante Python | Convertir HTML renderizado a PDF desde el worker. |
| Colas de esta instalación | Driver `database` de Laravel | Procesar informes e importaciones en segundo plano. |
| Pruebas | PHPUnit y pruebas de Livewire | Verificar reglas, permisos, importación e interfaces. |

Python participa en la generación del PDF. El negocio, los permisos y la persistencia permanecen en Laravel/PHP. Redis figura como una conexión opcional del framework, pero no es un servicio utilizado por el Compose actual.

### 2.3 Diagrama de arquitectura actual

```mermaid
flowchart TB
    browser["Navegador"] --> web["Nginx"]
    web --> app["Laravel · PHP-FPM"]
    app --> ui["Livewire · Blade · Filament"]
    app --> db["MariaDB"]
    app --> private["Archivos privados"]
    app --> jobs["Trabajos en base de datos"]
    jobs --> pdf["Worker reports"]
    jobs --> imports["Worker data-imports"]
    pdf --> render["Python · WeasyPrint"]
    render --> private
    imports --> db
    imports --> private
    scheduler["Scheduler Laravel"] --> cleanup["Limpieza de vistas previas"]
    cleanup --> private
    classDef service fill:#DBEAFE,stroke:#1D4ED8,color:#0F172A
    classDef storage fill:#DCFCE7,stroke:#15803D,color:#0F172A
    classDef worker fill:#F3E8FF,stroke:#7E22CE,color:#0F172A
    class browser,web,app,ui service
    class db,private,jobs storage
    class pdf,imports,render,scheduler,cleanup worker
```

La flecha indica dependencia o paso de trabajo, no una conexión de red directa en todos los casos. Los workers leen y actualizan la base compartida. No todos los módulos renderizan la misma interfaz: Filament se reserva para administración y Livewire también construye las páginas operativas.

### 2.4 Organización y responsabilidades

| Carpeta o capa | Responsabilidad | Ejemplo |
| --- | --- | --- |
| `Configuration` | Campos, pestañas, disposición, permisos y reglas | Configuración del editor y de la tabla. |
| `Actions` | Validación y ejecución de operaciones de negocio | Guardar cobertura o iniciar una carga. |
| `Queries` | Lecturas, filtros, alcance y resúmenes | Cumplimiento contractual o calendario visible. |
| `Models` | Entidades y relaciones Eloquent | Contrato, cobertura y visita. |
| `UI` y `Views` | Componentes Livewire, páginas y plantillas Blade | Editor lateral y pestañas de detalle. |
| `Jobs` | Trabajo asíncrono | Generación PDF e importaciones. |
| `Support` / `Import` | Utilidades y adaptadores especializados | Validar un paquete o resolver IDs de origen. |
| `database/migrations` | Evolución del esquema | Crear entidades y restricciones. |
| `database/seeders` | Configuración inicial y permisos | Roles y permisos por módulo. |
| `tests` | Evidencia automatizada | Protección de datos y reglas de cumplimiento. |
| `data` | Configuración, preparación e inventario del origen | INI, correspondencias, scripts y resultados. |

La separación modular está aplicada ampliamente, pero no todos los módulos tienen exactamente las mismas subcarpetas. Persisten componentes compartidos y rutas heredadas, por ejemplo `app/Modules/User` y `app/Livewire/User`, además de vistas de `app/Modules/Users`. Uniformar esos puntos es un pendiente de mantenimiento, no una arquitectura ya totalmente homogénea.

### 2.5 Ejecución y rendimiento

- El PDF y las cargas nuevas de clientes, historiales y contratos se procesan mediante colas.
- Las colas `reports` y `data-imports` usan workers separados para que una carga de datos no ocupe el proceso dedicado a informes.
- Se utilizan consultas con relaciones precargadas, caché de datos de página e invalidación cuando cambian registros o permisos.
- La autorización se comprueba antes de devolver datos; una respuesta en caché no sustituye esa comprobación.
- Las listas operativas mantienen el enfoque solicitado sin paginación. Esto exige seguir midiendo consultas, renderizado y transferencia conforme crezca el volumen.
- El proceso de actualización limpia y regenera cachés, aplica migraciones y reinicia procesos de cola.

Estos mecanismos existen en el código; todavía falta un informe de rendimiento del entorno instalado con tiempos, volumen y concurrencia reales.

### 2.6 Interfaces e identidad

La landing y la operación comparten una identidad clara con terracota `#BE4128`. Administración utiliza violeta `#5B4DB1` para diferenciar su contexto. Los colores están definidos en hexadecimal.

La operación usa tablas completas, vistas configurables, filtros por columna, agrupación y editores con pestañas. La existencia de esos controles no significa que cada combinación de módulo, dispositivo y volumen haya recibido una aceptación visual final.

## 3. Seguridad, autenticación y recuperación

### 3.1 Controles implementados

| Control | Implementación observada | Límite o verificación pendiente |
| --- | --- | --- |
| Contraseñas con hash | El modelo de usuario usa el cast `hashed`. | No se almacena una contraseña recuperable en texto claro. |
| Longitud de contraseña en administración | Mínimo de 12 caracteres en los flujos de gestión revisados. | No equivale a una política completa de rotación o de contraseñas comprometidas. |
| Usuario activo | Validación en login, middleware y autorización. | Una cuenta desactivada no debe seguir operando por conservar una sesión previa. |
| Límite de intentos | Login normal `throttle:6,1`; Google tiene límites propios en rutas. | Falta una política central de incidentes y alertas. |
| Sesión | Renovación al iniciar sesión; invalidación y nuevo token al salir. | El cierre global de otras sesiones no se documenta como función terminada. |
| CSRF | Middleware web de Laravel y protección de Filament. | Requiere conservar una configuración correcta de sesión y dominio. |
| Autorización en servidor | Gates, permisos y consultas con alcance. | Los alcances varían por entidad; no es un sistema multitenant aislado por empresa. |
| Protección de cuentas administrativas | Restricciones de edición/asignación y conservación de al menos un SuperAdmin activo. | Una recuperación excepcional de SuperAdmin todavía requiere procedimiento formal. |
| Google OAuth | `state`, PKCE, contexto con vencimiento y correo verificado. | Su uso real depende de configurar el proveedor y vincular las cuentas. |
| Archivos de trabajo | Directorio privado y entrega mediante controladores autorizados. | Hay que revisar permisos del servidor y la exposición pública al desplegar. |
| Datos originales de importación | Payloads persistidos cifrados en los modelos correspondientes. | No significa cifrado de toda la base ni de todo archivo de preparación. |
| Integridad de paquetes | SHA-256, conteos, IDs y detección de duplicados. | El hash verifica integridad; no acredita por sí mismo la autoría del archivo. |
| Concurrencia | Transacciones, bloqueos y versiones de edición. | Falta una prueba de carga concurrente en el entorno definitivo. |
| Credenciales y Git | `.gitignore` corregido excluye datos operativos y secretos locales. | No retira por sí solo secretos de commits históricos. |

Los paquetes congelados de importación y sus archivos de trabajo se guardan en almacenamiento privado. No debe afirmarse que todos esos archivos están cifrados solo porque los payloads de ciertos modelos sí lo estén.

### 3.2 Inicio de sesión con contraseña

El usuario ingresa correo y contraseña. El sistema valida las credenciales y que la cuenta esté activa, renueva el identificador de sesión y redirige al destino autorizado. El acceso a una pantalla concreta vuelve a depender de los permisos del usuario.

`/login` atiende la operación normal. Filament dispone de su acceso administrativo en `/admin`. Tener una sesión de usuario no concede automáticamente acceso al panel administrativo.

### 3.3 Inicio de sesión con Google

**Estado: desarrollado y sujeto a configuración.**

El usuario debe tener una cuenta local existente y vincular Google desde su perfil autenticado. La vinculación exige el mismo correo que el perfil y una identidad que Google indique como verificada. En el acceso posterior se valida la cuenta vinculada, su identidad y el estado activo del usuario.

No se crea una cuenta local ni se otorgan permisos por recibir un correo de Google. Cambiar de proveedor no cambia los permisos asignados en la aplicación.

Para activarlo en una instalación se deben configurar el cliente, secreto, callback permitido y habilitación del servicio. La configuración acepta HTTP para pruebas locales y exige HTTPS para callbacks que no sean locales.

**Importante:** ingresar con Google no acredita MFA propio de Maintenance APP. Aunque una cuenta Google utilice un segundo factor, el proyecto revisado no contiene una política propia que obligue y verifique ese segundo factor para cada acceso.

### 3.4 MFA

**Estado: pendiente; diseño propuesto para la siguiente etapa de acceso.**

Objetivo: exigir un segundo factor independiente de la contraseña cuando la política del sistema lo determine, especialmente en funciones administrativas.

| Elemento a diseñar | Comportamiento propuesto | Estado |
| --- | --- | --- |
| Política por rol | Definir si es obligatorio para SuperAdmin/Admin y opcional para otros perfiles. | Por aprobar. |
| Inscripción | Alta y verificación de un método, por ejemplo una aplicación TOTP. | Sin implementar. |
| Desafío de acceso | Evitar acceso a módulos antes de completar el factor exigido. | Sin implementar. |
| Códigos de recuperación | Emisión, custodia por el usuario, uso único y regeneración controlada. | Sin implementar. |
| Reautenticación | Confirmación para cambiar correo, factores o realizar acciones sensibles. | Sin implementar como política integral. |
| Revocación y recuperación | Verificar identidad y registrar la intervención para recuperar un factor perdido. | Sin implementar. |
| Auditoría | Registrar inscripción, fallo, recuperación y desactivación de factores sin guardar secretos en logs. | Sin implementar. |

No se define un proveedor concreto ni se da por aprobada una tecnología adicional en este informe.

### 3.5 Recuperación de contraseña

**Estado: no disponible como flujo autónomo completo.**

Existe `password_reset_tokens` y la configuración de Laravel para su broker. No se encontraron rutas y pantallas activas de solicitud, correo de recuperación y restablecimiento que completen el proceso para el usuario. La existencia de la tabla no demuestra que «Olvidé mi contraseña» funcione.

La administración de usuarios permite establecer una contraseña nueva a una cuenta editable, bajo los permisos correspondientes. Esto es una operación administrativa, no una recuperación autónoma con verificación por correo.

El objetivo es agregar solicitud de recuperación, respuesta que no revele si el correo existe, token temporal de uso único, envío de correo, validación de nueva contraseña, confirmación al titular y política de revocación de sesiones. Cada paso debe probarse con el servicio de correo real antes de anunciarlo como disponible.

### 3.6 Recuperación de cuenta

**Estado: en diseño.** Recuperar una cuenta significa recuperar el control de la identidad cuando el usuario pierde su correo, el acceso a Google o su segundo factor. Es un problema distinto de cambiar una contraseña.

El diseño debe contemplar:

1. Identificar el tipo de pérdida de acceso y el usuario afectado.
2. Verificar la identidad por un medio previamente acordado, no solo por conocer su nombre o documento.
3. Exigir intervención autorizada para cambiar correo, desvincular factores o recuperar una cuenta administrativa.
4. Evitar que quien solicita la recuperación apruebe su propia excepción administrativa.
5. Registrar la decisión, la persona que la autorizó y la revocación de sesiones/factores aplicable.
6. Notificar al titular por los medios disponibles y conservar evidencia del cierre.

El sistema aún no ofrece este expediente ni su aprobación. Los códigos MFA y el procedimiento excepcional del último SuperAdmin deben diseñarse junto con esta función.

### 3.7 Seguridad pendiente de despliegue

La configuración de HTTPS, las cookies seguras, el dominio, el correo, la exposición de puertos y la custodia de secretos dependen del servidor definitivo. El Compose local publica servicios en loopback; ese comportamiento no demuestra que un VPS ya esté endurecido.

No se acredita en este avance una auditoría de penetración, certificación de seguridad, auditoría inmutable, detección de intrusiones ni cumplimiento de una norma específica. Esas verificaciones requieren alcance y evidencia propios.

## 4. Roles, funciones y alcance de acceso

### 4.1 Modelo utilizado

Una cuenta puede tener varios roles. Los roles reúnen permisos y el modelo también admite permisos directos al usuario. El acceso efectivo se determina en el servidor; la interfaz no constituye el único control.

Los seeders agregan permisos de forma idempotente y conservan personalizaciones. Por tanto, la matriz siguiente describe los valores iniciales del código revisado. No certifica los permisos efectivos de una base que pudo haber sido modificada desde administración.

### 4.2 Perfiles operativos principales

| Rol presente en la configuración | Función prevista | Facultades iniciales verificadas | Restricciones relevantes |
| --- | --- | --- | --- |
| `SuperAdmin` | Gobierno global del sistema. | Bypass de autorización para usuario activo y acceso administrativo. | Protecciones para no dejar el sistema sin un SuperAdmin activo. Respaldos aún no implementados. |
| `Administrador` / `Admin` | Administrar la operación y configurar módulos autorizados. | Gestión de flujo, catálogos, contactos, contratos, planificación, cargas y datos sensibles de ingenieros. | El panel requiere además habilitación administrativa; no puede asumir las facultades de SuperAdmin para editar cuentas administrativas o elevar roles. |
| `Técnico` / `Engineer` | Ejecutar trabajo técnico y mantener su evidencia. | Lectura de equipos/clientes y gestión de tickets, servicios, actividades e informes bajo su alcance; aplicación de protocolos. | Sin gestión inicial de contratos, planes o importaciones; sin permiso sensible de ingenieros. |
| `CEO` | Consultar la operación y sus relaciones para supervisión. | Lectura del flujo con `workflow.view_all`, catálogos, contactos, contratos, planificación, protocolos e ingenieros. | Sin gestión inicial de esos módulos ni administración de importaciones. La lectura no equivale a un dashboard ejecutivo completo. |

Los nombres `Admin`/`Administrador` y `Engineer`/`Técnico` se conservan como variantes utilizadas por los seeders. No existe una jerarquía automática por el texto del nombre: sus facultades dependen de los permisos concedidos.

### 4.3 Otros roles que existen en código

| Nombre | Situación actual |
| --- | --- |
| `Cliente`, `Instructor`, `Marketing` | Se crean como roles base heredados, pero el seeder principal no les concede un flujo completo de Maintenance APP. No deben presentarse como portal cliente o módulos de formación terminados. |
| `Ingeniero`, `Asesor comercial`, `Usuario` | Aparecen en un seeder histórico separado. No forman parte de la matriz funcional garantizada por el seeder principal actual. Requieren conciliación de nombres y permisos. |

Antes de una entrega productiva conviene unificar los nombres definitivos de roles y revisar las asignaciones reales sin retirar permisos personalizados de forma silenciosa.

### 4.4 Matriz resumida de permisos iniciales

**G:** gestión; **L:** lectura; **A:** aplicación de protocolos; **—:** no concedido inicialmente. SuperAdmin activo mantiene acceso global por Gate.

| Área | SuperAdmin | Admin / Administrador | Técnico / Engineer | CEO |
| --- | --- | --- | --- | --- |
| Clientes y equipos | G | G | L | L |
| Tickets, servicios, actividades e informes | G | G | G, según alcance | L global del flujo |
| Fabricantes, marcas y modelos | G | G | L | L |
| Contactos | G | G | L | L |
| Contratos y coberturas | G | G | L, según alcance | L |
| Planificación | G | G | L, según alcance | L |
| Protocolos | L + A | L + A | L + A | L |
| Ingenieros de servicio: consulta | L | L | L | L |
| Ingenieros de servicio: datos sensibles | Sí | Sí | — | — |
| Gestión de datos e importaciones | G | G | — | — |
| Acceso al panel | Sí | Condicionado a bandera y permiso | No por el rol técnico solo | No por el rol CEO solo |
| Diseñador de plantillas | Sí | Concedido inicialmente a `Administrador`; `Admin` requiere asignación y ambos requieren acceso al panel | No por el rol técnico solo | No por el rol CEO solo |

La gestión de usuarios e instituciones requiere sus permisos específicos y las restricciones del administrador actuante. Los seeders no vuelven equivalentes todas las capacidades de `Admin` y `Administrador`: por ejemplo, los permisos base de usuarios/panel se asignan explícitamente a `Administrador` en `DatabaseSeeder`.

### 4.5 Alcance real de los registros

- Tickets y servicios se restringen por técnico para quienes no tienen `workflow.view_all`.
- Actividades e informes aplican alcance a través del servicio.
- Planes se limitan por autor, técnico o visitas asignadas cuando no hay lectura global.
- Contratos se muestran por autor o por planes visibles asociados.
- El lector de calendario hereda las restricciones de planificación.
- Clientes, equipos y contactos no tienen necesariamente el mismo filtro de propietario que un servicio. No debe asumirse aislamiento por institución para toda la aplicación.

**Cuenta de acceso, contacto e ingeniero histórico son conceptos distintos.** `users` autentica y recibe permisos; `contacts` representa personas de contacto; `field_engineers` conserva ingenieros de servicio recibidos. Una importación de ingenieros no crea automáticamente usuarios ni contraseñas.

## 5. Respaldos configurables: diseño pendiente

### 5.1 Estado actual

**La función de respaldos automáticos configurables está en diseño y no está implementada.** No hay una política operativa de frecuencia/retención ni un módulo de restauración terminado.

Las actualizaciones actuales no generan respaldos automáticos. Esta decisión se mantiene: un futuro servicio de respaldos debe ser una función explícita y configurable, independiente de `Actualizar.cmd`. Los volúmenes Docker conservan datos entre ejecuciones, pero no sustituyen una copia de respaldo.

### 5.2 Objetivo funcional

Permitir que una persona autorizada defina cuándo se respalda, qué información se incluye, dónde se conserva, por cuánto tiempo y cómo se verifica su recuperación.

| Parámetro propuesto | Opciones o definición a concretar | Estado |
| --- | --- | --- |
| Activación | Habilitar o pausar una política. | En diseño. |
| Frecuencia | Cada N horas, diario, semanal o mensual. | En diseño; sin frecuencia activa. |
| Hora y zona horaria | Ventana horaria y zona de la instalación, por ejemplo `America/Guayaquil`. | En diseño. |
| Contenido | Base, documentos privados, imágenes necesarias y configuración protegida. | En diseño. |
| Destino | Local, almacenamiento externo o remoto autorizado. | Por elegir. |
| Retención | Cantidad de copias o antigüedad, con política de limpieza. | Por aprobar. |
| Cifrado | Protección del archivo y mecanismo de custodia de la clave. | Por definir. |
| Verificación | Hash, existencia, tamaño, finalización y prueba de restauración. | En diseño. |
| Fallos | Estado visible, reintentos y aviso por un canal configurado. | En diseño. |
| Ejecución manual | Crear una copia fuera del calendario con permisos y registro. | En diseño. |
| Restauración | Seleccionar una copia válida y recuperar mediante un procedimiento autorizado. | En diseño. |
| Exclusiones | Cachés, vistas previas caducadas y otros temporales regenerables. | Por aprobar. |

No se fija un intervalo por defecto en este documento ni se activa una programación.

### 5.3 Flujo previsto

```mermaid
flowchart TB
    policy["Política configurada"] --> schedule["Programación"]
    schedule --> lock["Control de ejecución única"]
    lock --> database["Copia consistente de base"]
    lock --> files["Copia de archivos incluidos"]
    database --> package["Paquete y manifiesto"]
    files --> package
    package --> verify["Verificar integridad"]
    verify --> store["Guardar en destino"]
    store --> retention["Aplicar retención"]
    verify --> result["Registrar resultado"]
    retention --> result
    result --> restore["Prueba de restauración"]
    classDef draft fill:#FEF9C3,stroke:#A16207,color:#0F172A,stroke-dasharray:5 3
    class policy,schedule,lock,database,files,package,verify,store,retention,result,restore draft
```

**Todo este diagrama describe diseño futuro.** Una copia no se considera utilizable solamente porque el archivo exista: el criterio de aceptación debe incluir restaurar en un entorno separado y comprobar base, archivos y acceso.

### 5.4 Claves y restauración

Hay datos cifrados mediante la clave de aplicación. Respaldar únicamente las tablas sin una estrategia segura para recuperar la clave necesaria puede dejar payloads ilegibles. La custodia de claves y configuración debe resolverse como parte del diseño, con acceso separado del uso normal de la aplicación.

La restauración debe contemplar consistencia entre base y archivos, ventana de indisponibilidad, autorización, validación de versión y verificación posterior. No se define una reversión automática de migraciones de datos.

### 5.5 Criterios de aceptación propuestos

- Una política puede configurarse y ejecutarse a la hora prevista.
- No se solapan dos ejecuciones de la misma política.
- Un fallo no aparece como respaldo exitoso.
- La retención conserva las copias que la política exige.
- Solo usuarios autorizados acceden a copias, claves o restauración.
- La copia seleccionada se restaura en un entorno aislado con evidencia de verificación.
- El resultado y los fallos quedan registrados sin exponer credenciales.

## 6. Base de datos objetivo

### 6.1 Objetivo de negocio

Llegar a una base relacional coherente donde se pueda seguir el ciclo completo de un equipo: catálogo, propietario y ubicación, contactos, contratos y coberturas, mantenimiento programado, evento o ticket, servicio realizado, protocolo aplicado, evidencias, repuestos e informe técnico.

La base final debe permitir responder, con datos trazables: qué equipo es, a quién pertenece, dónde está, qué obligación tiene cada contrato para ese equipo, cuándo corresponde una visita, quién la atendió, qué se hizo y qué evidencia respalda el cumplimiento.

### 6.2 Principios del modelo objetivo

1. **Identidad estable:** no usar nombre comercial, correo o serie como sustituto de una identidad interna. La serie visible de un equipo no se impone como única.
2. **Relaciones explícitas:** distinguir cliente, institución, contacto, cuenta de acceso e ingeniero histórico.
3. **Cobertura propia por equipo:** un contrato puede incluir equipos con frecuencias y vigencias diferentes, incluso de varios años.
4. **Planificación separada de ejecución:** una visita prevista no acredita un servicio realizado.
5. **Cumplimiento demostrable:** contar una visita una sola vez cuando existe un servicio completado asociado por el flujo previsto.
6. **Origen conservado:** mantener IDs, hashes y originales necesarios para revisar la migración.
7. **Versiones y evidencia:** conservar el contexto de protocolos e informes utilizados en cada servicio.
8. **Pendientes visibles:** una relación sin resolver no se completa con datos inventados.
9. **Archivos vinculados y protegidos:** asociar documentos a su entidad con integridad y control de acceso.
10. **Operación independiente del exportador:** el sistema final debe funcionar con sus entidades nativas, conservando la trazabilidad histórica donde sea necesaria.

### 6.3 Qué falta para llegar a ese objetivo

| Capacidad objetivo | Base actual | Brecha principal |
| --- | --- | --- |
| Identificación y catálogo del equipo | Equipos, fabricantes, marcas y modelos. | Terminar relaciones y revisar datos recibidos. |
| Cliente e institución actuales e históricos | Historiales QC/RC y resolución controlada. | Resolver conflictos y referencias pendientes en la instalación real. |
| Personas relacionadas con cada equipo | Contactos y vínculos con cliente/institución. | Falta la fuente maestra y adaptar asociaciones directas de equipo. |
| Contrato por equipo con vigencia propia | Contratos, asociaciones importadas y coberturas. | Confirmar coberturas y condiciones reales. |
| Cronograma unificado | Planes, visitas y calendario nativos. | Adaptar el cronograma histórico AC después de validar sus registros. |
| Evidencia técnica del servicio | Servicios, actividades, protocolos e informes. | Completar adaptadores de actividades, hallazgos y documentos recibidos. |
| Repuestos instalados y requeridos | Fuentes detectadas en la revisión de datos. | Falta una entidad y flujo operativo completo confirmado. |
| Documentación de equipos/modelos | Parte de los adjuntos y documentos de servicio existe. | Falta un módulo documental integral por equipo/modelo. |
| Firmas individuales y vinculadas al servicio | El formato de informe contempla configuración de presentación. | Falta acreditar entidad de firma y circuito de captura/consentimiento completo. |
| Acceso recuperable con MFA | Usuarios, roles y Google vinculados. | MFA, recuperación y auditoría de esas operaciones. |
| Continuidad operativa | Volúmenes, trazabilidad de cargas y diagnóstico. | Respaldos programados y restauración verificada. |

### 6.4 Ampliación conceptual del modelo

Los nombres naranjas siguientes son **propuestas de diseño**, no tablas existentes ni denominaciones definitivas aprobadas. Los nombres de entidades actuales se conservan en inglés.

```mermaid
flowchart TB
    equipment["equipment"]:::catalog
    services["services"]:::operation
    contacts["contacts"]:::org
    equipment_contact_links["equipment_contact_links"]:::future
    spare_parts["spare_parts"]:::future
    installed_spare_parts["installed_spare_parts"]:::future
    equipment_documents["equipment_documents"]:::future
    service_signatures["service_signatures"]:::future

    equipment -.-> equipment_contact_links
    contacts -.-> equipment_contact_links
    equipment -.-> equipment_documents
    equipment -.-> installed_spare_parts
    services -.-> installed_spare_parts
    spare_parts -.-> installed_spare_parts
    services -.-> service_signatures
    contacts -.-> service_signatures
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef future fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-dasharray:5 3
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef org fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Las líneas punteadas representan relaciones propuestas. El flujo de una firma nueva debe crear un registro independiente de esa ocasión; no debe reutilizar una firma anterior. El diseño definitivo de documentos, repuestos y firmas exige revisar reglas, permisos y fuentes antes de migrar datos.

Las futuras tablas de MFA, recuperación, auditoría y respaldos se definirán al aprobar esos módulos. No se añaden al inventario actual.

## 7. Base de datos actual: entidades y gráficos

### 7.1 Qué representan los gráficos

Los gráficos siguientes contienen **solo nombres de tablas actuales y sus relaciones**, sin columnas ni atributos. Los nombres corresponden a las migraciones revisadas. Se dividen por dominio para conservar legibilidad. Se muestran las relaciones principales; las referencias repetidas de autoría y las tablas técnicas no se dibujan en todos los bloques. El inventario posterior sí incluye todas las tablas documentadas.

Una flecha continua va de una entidad referenciada a la entidad que guarda la referencia. No expresa por sí misma obligatoriedad o cardinalidad. Las referencias opcionales y las relaciones polimórficas se explican fuera del gráfico. Una línea punteada indica relación lógica sin una clave foránea directa equivalente en el esquema.

| Color | Estado de la entidad |
| --- | --- |
| Verde `#DCFCE7` | Entidad implementada en el código revisado. |
| Naranja `#FFEDD5` | Entidad propuesta que falta desarrollar. |

Los colores indican desarrollo de la estructura, no que todos los datos estén importados, conciliados o aceptados por el cliente. Las entidades actuales permanecen verdes aunque tengan información histórica pendiente. Las propuestas naranjas se muestran en el apartado 6.4. Las líneas punteadas también pueden representar relaciones lógicas existentes; su significado depende del contexto y no del color.

### 7.2 Catálogos, equipos y asignaciones históricas

```mermaid
flowchart TB
    manufacturers["manufacturers"]:::catalog
    brands["brands"]:::catalog
    equipment_models["equipment_models"]:::catalog
    equipment["equipment"]:::catalog
    clients["clients"]:::org
    institutions["institutions"]:::org
    equipment_client_histories["equipment_client_histories"]:::integration
    equipment_institution_histories["equipment_institution_histories"]:::integration

    manufacturers --> brands
    brands --> equipment_models
    brands --> equipment
    equipment_models --> equipment
    clients --> equipment
    institutions --> equipment
    clients --> equipment_client_histories
    equipment --> equipment_client_histories
    institutions --> equipment_institution_histories
    equipment --> equipment_institution_histories
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef integration fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef org fill:#DCFCE7,stroke:#15803D,color:#14532D
```

`equipment` conserva las relaciones actuales; las tablas de historial preservan las asignaciones recibidas. Cliente e institución pueden quedar temporalmente sin resolver en un equipo importado. Un vínculo actual distinto no se reemplaza silenciosamente por elegir el ID mayor o un nombre parecido.

### 7.3 Tickets, servicios e ingenieros

```mermaid
flowchart TB
    equipment["equipment"]:::catalog
    users["users"]:::access
    tickets["tickets"]:::operation
    services["services"]:::operation
    activities["activities"]:::operation
    field_engineers["field_engineers"]:::operation
    ticket_field_engineer["ticket_field_engineer"]:::integration
    technical_reports["technical_reports"]:::report

    equipment --> tickets
    users --> tickets
    users --> services
    tickets --> services
    services --> activities
    services --> technical_reports
    tickets --> ticket_field_engineer
    field_engineers --> ticket_field_engineer
    field_engineers --> services
    classDef access fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef integration fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef report fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Una cuenta `users` y un registro de `field_engineers` no son intercambiables. Los servicios recibidos pueden conservar relaciones pendientes con ticket o usuario técnico; esta flexibilidad de migración no elimina las validaciones del flujo nativo. El solicitante del ticket es opcional y puede diferir del técnico asignado.

### 7.4 Contactos y solicitantes

```mermaid
flowchart TB
    clients["clients"]:::org
    institutions["institutions"]:::org
    contacts["contacts"]:::org
    contact_links["contact_links"]:::org
    tickets["tickets"]:::operation

    clients --> contact_links
    institutions --> contact_links
    contacts --> contact_links
    contacts --> tickets
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef org fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Un vínculo `contact_links` se dirige a un cliente **o** a una institución; no significa que ambos deban estar presentes. Un contacto puede tener varios vínculos. La relación hacia tickets representa al solicitante opcional. Las asociaciones directas entre equipo y contacto todavía no tienen un módulo nativo equivalente terminado.

### 7.5 Contratos, asociaciones recibidas y coberturas

```mermaid
flowchart TB
    clients["clients"]:::org
    equipment["equipment"]:::catalog
    maintenance_contracts["maintenance_contracts"]:::planning
    contract_equipment_sources["contract_equipment_sources"]:::integration
    contract_equipment_coverages["contract_equipment_coverages"]:::planning
    maintenance_plans["maintenance_plans"]:::planning

    clients --> maintenance_contracts
    maintenance_contracts --> contract_equipment_sources
    equipment --> contract_equipment_sources
    maintenance_contracts --> contract_equipment_coverages
    equipment --> contract_equipment_coverages
    contract_equipment_coverages --> maintenance_plans
    equipment --> maintenance_plans
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef integration fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef org fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef planning fill:#DCFCE7,stroke:#15803D,color:#14532D
```

`contract_equipment_sources` guarda la asociación recibida, incluso con referencias pendientes. `contract_equipment_coverages` representa la cobertura confirmada con vigencia propia. No se convierten automáticamente en la misma entidad.

Un plan puede ser contractual mediante una cobertura o independiente por equipo. La importación de contratos no genera visitas. El contrato nuevo queda inactivo hasta su revisión.

### 7.6 Planificación y ejecución

```mermaid
flowchart TB
    equipment["equipment"]:::catalog
    users["users"]:::access
    maintenance_plans["maintenance_plans"]:::planning
    maintenance_visits["maintenance_visits"]:::planning
    tickets["tickets"]:::operation
    services["services"]:::operation

    equipment --> maintenance_plans
    users --> maintenance_plans
    maintenance_plans --> maintenance_visits
    users --> maintenance_visits
    maintenance_visits --> tickets
    tickets --> services
    users --> services
    classDef access fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef planning fill:#DCFCE7,stroke:#15803D,color:#14532D
```

La visita se relaciona con un ticket por un vínculo explícito y único cuando existe. El cumplimiento se deriva de servicios completados de ese ticket. Resolver solo el ticket no acredita mantenimiento cumplido. Reabrir el único servicio completado hace que se recalcule el cumplimiento.

La lectura puede hacerse por año, mes, semana o día. Un compromiso mensual conserva su precisión mensual; mostrarlo en una semana no inventa una fecha exacta.

### 7.7 Protocolos y evidencia técnica

```mermaid
flowchart TB
    maintenance_protocols["maintenance_protocols"]:::protocol
    maintenance_protocol_steps["maintenance_protocol_steps"]:::protocol
    maintenance_protocol_files["maintenance_protocol_files"]:::protocol
    service_protocol_applications["service_protocol_applications"]:::protocol
    services["services"]:::operation
    activities["activities"]:::operation

    maintenance_protocols --> maintenance_protocol_steps
    maintenance_protocol_steps --> maintenance_protocol_files
    maintenance_protocols --> service_protocol_applications
    services --> service_protocol_applications
    service_protocol_applications --> activities
    maintenance_protocol_steps --> activities
    services --> activities
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef protocol fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Las aplicaciones y las actividades conservan snapshots del protocolo utilizado. Esto permite mantener contexto histórico aunque la fuente de un protocolo cambie. Algunas filas recibidas pueden seguir pendientes de resolver contra su protocolo padre.

### 7.8 Plantillas, informes y PDF

```mermaid
flowchart TB
    users["users"]:::access
    services["services"]:::operation
    report_templates["report_templates"]:::report
    report_template_versions["report_template_versions"]:::report
    technical_reports["technical_reports"]:::report
    report_generations["report_generations"]:::report

    report_templates --> report_template_versions
    users --> report_template_versions
    report_templates --> technical_reports
    services --> technical_reports
    report_templates --> report_generations
    technical_reports --> report_generations
    users --> report_generations
    classDef access fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef report fill:#DCFCE7,stroke:#15803D,color:#14532D
```

El informe técnico guarda su contexto; una generación representa un trabajo de renderizado y su estado. Una prueba de plantilla puede generar PDF sin informe técnico asociado. El identificador de versión publicada en la plantilla se gestiona en la lógica de aplicación y no se añade aquí como una clave foránea física que no existe.

La vista previa genera un archivo temporal privado, con vencimiento y limpieza programada. Por tanto, el comportamiento actual sí utiliza almacenamiento temporal del PDF; no debe describirse como renderizado sin ninguna escritura a disco. La conservación de documentos históricos de servicio es otro circuito.

### 7.9 Usuarios, Google, roles y permisos

```mermaid
flowchart TB
    institutions["institutions"]:::org
    users["users"]:::access
    google_accounts["google_accounts"]:::access
    roles["roles"]:::access
    permissions["permissions"]:::access
    model_has_roles["model_has_roles"]:::access
    model_has_permissions["model_has_permissions"]:::access
    role_has_permissions["role_has_permissions"]:::access

    institutions --> users
    users --> google_accounts
    roles --> model_has_roles
    permissions --> model_has_permissions
    roles --> role_has_permissions
    permissions --> role_has_permissions
    users -.-> model_has_roles
    users -.-> model_has_permissions
    classDef access fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef org fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Las tablas `model_has_roles` y `model_has_permissions` son polimórficas. Su enlace al usuario se representa punteado porque se resuelve mediante tipo e identificador del modelo, no mediante una FK convencional a `users`.

Una tabla de tokens de recuperación no aparece conectada a usuarios en este gráfico porque se identifica por correo y no contiene una FK a `users`. `sessions` conserva un identificador de usuario indexado, pero su migración tampoco declara una FK convencional. Esas tablas sí figuran en el inventario completo.

### 7.10 Documentos y rastreo de importaciones

```mermaid
flowchart TB
    equipment["equipment"]:::catalog
    received_equipment["received_equipment"]:::integration
    tickets["tickets"]:::operation
    ninox_ticket_imports["ninox_ticket_imports"]:::integration
    services["services"]:::operation
    ninox_service_imports["ninox_service_imports"]:::integration
    service_documents["service_documents"]:::integration

    equipment --> received_equipment
    equipment --> tickets
    tickets --> ninox_ticket_imports
    tickets --> services
    services --> ninox_service_imports
    services --> service_documents
    classDef catalog fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef integration fill:#DCFCE7,stroke:#15803D,color:#14532D
    classDef operation fill:#DCFCE7,stroke:#15803D,color:#14532D
```

Estos nombres son los reales del esquema vigente, incluidos los prefijos históricos. Su presencia en este documento no implica añadir etiquetas del exportador a la interfaz. Los rastros de migración deben conservarse o transformarse con una estrategia explícita; renombrarlos no forma parte de este informe.

`data_source_records` y `ninox_catalog_imports` relacionan entidades mediante discriminadores e identificadores de registro. No se dibuja una FK directa a cada tabla de negocio porque el esquema no la define. `data_import_runs` registra las ejecuciones solicitadas por usuario y sus resultados. Los archivos originales congelados también forman parte de la evidencia privada del proceso.

### 7.11 Inventario completo del esquema documentado

La revisión identifica **55 tablas declaradas por las migraciones del proyecto**, contando las cinco tablas de autorización con sus nombres configurados. Se excluye la tabla interna `migrations`, creada por el gestor de migraciones de Laravel. Es un inventario de código, no un conteo consultado en producción.

Cada tabla figura una sola vez en la clasificación siguiente. Las relaciones transversales pueden aparecer en más de un gráfico.

| Dominio | Cantidad | Tablas existentes |
| --- | --- | --- |
| Organización y acceso | 10 | `institutions`, `users`, `google_accounts`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `password_reset_tokens`, `sessions` |
| Clientes y contactos | 3 | `clients`, `contacts`, `contact_links` |
| Catálogos y equipos | 6 | `manufacturers`, `brands`, `equipment_models`, `equipment`, `equipment_client_histories`, `equipment_institution_histories` |
| Operación técnica | 6 | `tickets`, `services`, `activities`, `field_engineers`, `ticket_field_engineer`, `service_documents` |
| Contratos y planificación | 5 | `maintenance_contracts`, `contract_equipment_sources`, `contract_equipment_coverages`, `maintenance_plans`, `maintenance_visits` |
| Protocolos | 4 | `maintenance_protocols`, `maintenance_protocol_steps`, `maintenance_protocol_files`, `service_protocol_applications` |
| Informes y plantillas | 4 | `report_templates`, `report_template_versions`, `technical_reports`, `report_generations` |
| Importación y conciliación | 7 | `data_import_runs`, `data_source_records`, `received_equipment`, `ninox_service_imports`, `ninox_ticket_imports`, `ninox_catalog_imports`, `ninox_catalog_assets` |
| Preferencias e interfaz | 5 | `operation_views`, `operation_view_preferences`, `operation_record_creations`, `brand_settings`, `ui_color_settings` |
| Infraestructura Laravel | 5 | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |

No todas las tablas tienen una pantalla propia: algunas son pivotes, soporte de la interfaz, evidencia de importación o infraestructura del framework. En particular, `password_reset_tokens` y `job_batches` no acreditan por su mera existencia un flujo completo de recuperación o una interfaz de lotes.

### 7.12 Límites actuales del esquema

- No hay una entidad operativa terminada para cada fuente recibida del exportador.
- Las firmas no tienen una entidad de captura y recuperación integral acreditada por esta revisión.
- No existen tablas propias de políticas y ejecuciones de respaldo.
- No existen tablas propias de inscripción/desafíos MFA documentadas como implementadas.
- La trazabilidad de importación no equivale a una auditoría general de cada edición, lectura, acceso o exportación.
- Las relaciones pendientes se permiten en determinados registros históricos para conservar el dato sin inventar padres.
- La institución de un usuario no constituye una frontera multitenant para todas las consultas del sistema.

## 8. Migración, calidad y trazabilidad de datos

### 8.1 Flujo actual

1. El usuario define el origen en `data/configuracion.ini` mediante `dir="RUTA_ABSOLUTA"`.
2. El lector inventaría las carpetas `DataSanitized` y genera diagnóstico. Inventariar no importa registros.
3. `data/correspondencias.json` contiene un único mapa entre nombres de origen y entidades del desarrollo.
4. Los preparadores de clientes, historiales y contratos producen paquetes privados con manifiesto, IDs, cantidad y SHA-256.
5. El administrador inicia la carga desde Gestión de datos.
6. El trabajo congela su entrada y se ejecuta mediante cola, con validación de permisos y escritura transaccional.
7. El resultado registra creados, existentes, actualizados, rechazados y conflictos según el adaptador.
8. El usuario descarga ACK, estado y errores para revisar y corregir pendientes.

Las cargas anteriores de equipos, tickets, catálogos, ingenieros, servicios y protocolos conservan sus adaptadores y mecanismos particulares. No todos los importadores históricos utilizan exactamente el nuevo circuito de botón y cola; algunos son invocados por comandos durante la actualización.

### 8.2 Diferenciar estados

| Término | Qué acredita | Qué no acredita |
| --- | --- | --- |
| Detectado | Hay una carpeta o inventario reconocible. | Que sus registros estén disponibles en la base. |
| Preparado | Se leyó y validó un paquete para su ejecución. | Que el botón de carga ya haya sido ejecutado. |
| En cola / procesando | Existe una ejecución solicitada o activa. | Que haya terminado correctamente. |
| Importado | La ejecución aplicó registros y dejó su resultado. | Que todas sus relaciones y campos estén completos. |
| Existente | Se reconoció el origen ya tratado sin duplicarlo. | Que el origen pueda sobrescribir libremente ediciones locales. |
| Pendiente / conflicto | Falta resolver una referencia o existe una contradicción. | Que deba rellenarse automáticamente con datos inventados. |

### 8.3 Fuentes conocidas y alcance

| Fuente identificada | Destino / revisión | Estado del adaptador |
| --- | --- | --- |
| Clientes A | `clients` | Disponible para campos base. |
| Centros médicos B | `institutions` | Disponible; ciudad/contacto pueden necesitar conciliación. |
| Equipos C | `equipment`, `received_equipment` | Disponible; asignaciones actuales se revisan con historiales. |
| Centro asociado QC | `equipment_institution_histories` | Disponible con resolución controlada. |
| Clientes asociados RC | `equipment_client_histories` | Disponible con resolución controlada. |
| Contratos D | `maintenance_contracts` | Disponible en 11.65.0, inactivos para revisión. |
| Equipos asociados a contrato DB | `contract_equipment_sources` | Disponible; cobertura por confirmar. |
| Cronograma AC | Planificación histórica por adaptar | Pendiente de validar registros y semántica. |
| Contactos de equipo R y cliente/contacto X | Asociaciones de personas | Falta la tabla maestra y el adaptador completo. |
| Marcas N y modelos O | `brands`, `equipment_models` | Adaptadores anteriores disponibles. |
| Ingenieros T | `field_engineers` y relaciones recibidas | Disponible; sin crear usuarios de acceso. |
| Tickets F y bitácoras K | `tickets`, `services` y rastros | Disponible con relaciones históricas por conciliar. |
| Protocolos GB y pasos HB | Protocolos y pasos | Disponible; filas sin padre permanecen pendientes. |
| Actividades/hallazgos LB, repuestos AD y otros documentos | Evidencia y módulos por completar | No se da por completada su carga integral. |

Las cantidades del inventario recibido no se presentan como cantidades instaladas. Este informe no lee el resultado actual de las cargas en la PC del usuario.

### 8.4 Condiciones que se conservan

No se confunden IDs externos con IDs locales. Repetir un mismo paquete no debe duplicar entidades; un origen cambiado o un código ocupado se informa como conflicto. La carga no usa similitud de nombres para fusionar clientes, centros o contratos.

Las asociaciones de equipo vigentes se seleccionan con reglas verificables y fechas cuando corresponde, conservando vínculos locales que contradigan el origen para revisión. En contratos, una asociación recibida no crea automáticamente cobertura, frecuencia, compromiso ni visita.

### 8.5 Acciones generales pendientes

Los botones funcionales actuales son cargas iniciales específicas. La operación general destructiva **Update**, **Erase** y **Seed** sigue pendiente de adaptación y validación. La pantalla lo indica; este documento no la considera terminada ni la confunde con la actualización del código mediante `Actualizar.cmd`.

## 9. Avance funcional por módulo

| Módulo | Lo desarrollado | Trabajo que falta cerrar |
| --- | --- | --- |
| Instituciones | Gestión visual y relación con usuarios/equipos. | Conciliar datos, contactos y campos recibidos. |
| Usuarios | Gestión, roles, activación y protección de cuentas administrativas. | MFA, recuperación y uniformidad final de organización interna. |
| Clientes | Gestión y carga base desde origen. | Relaciones, formatos y conflictos pendientes. |
| Fabricantes, marcas y modelos | Catálogos relacionados y vínculos con equipos. | Completar orígenes, fabricantes y documentación faltante. |
| Equipos | Consulta/gestión, relaciones actuales y detalle de historiales. | Resolver asignaciones pendientes y completar campos reales. |
| Contactos | Personas y vínculos con clientes o instituciones. | Importar maestro y adaptar asociaciones de equipos. |
| Tickets | Origen, solicitante opcional, equipo y asignación técnica. | Conciliar todos los históricos y validar recorridos de cada perfil. |
| Servicios | Registro del trabajo, estados, técnico y relación al ticket. | Completar evidencia histórica y aprobación de negocio donde corresponda. |
| Actividades | Hallazgos/resultados y evidencia relacionada. | Adaptador completo de la fuente histórica y revisión de adjuntos. |
| Protocolos | Carga de protocolos/pasos y aplicación al servicio. | Resolver padres pendientes y revisar versiones de origen. |
| Informes | Plantillas configurables, versiones, snapshots, cola y vista previa. | Aceptación final de formatos y circuito completo de firmas. |
| Contratos | Gestión, asociaciones importadas, coberturas por equipo y cumplimiento. | Confirmar datos y vigencias reales, documentos y condiciones. |
| Planificación | Frecuencias, visitas, calendario y vínculo con ticket. | Importación del cronograma histórico y validación operativa con datos conciliados. |
| Gestión de datos | Inventario, mapa único, diagnóstico, cargas y resultados. | Resto de adaptadores y acciones destructivas con reglas aprobadas. |
| Respaldos | Diseño documentado. | Desarrollo completo y prueba de restauración. |

## 10. Validación y límites de la evidencia

### 10.1 Evidencia de la entrega 11.65.0

La entrega documentó **113 casos funcionales únicos validados**. En la primera ejecución, 112 terminaron correctamente y una prueba PDF no pudo ejecutarse por una dependencia ausente en el entorno de prueba. Esa prueba pasó al repetirla con WeasyPrint 57.2 y pydyf 0.5.0. También se repitieron dos casos de interfaz tras ajustar el rótulo de equipos con cobertura.

Esta es evidencia de la validación de esa entrega; no se anuncia una nueva ejecución de la suite por redactar este informe.

| Comprobación reportada | Alcance |
| --- | --- |
| Casos funcionales | Contratos/importación, planificación, calendario, contactos relacionados al flujo, protocolos, registros, informes y gestión de datos según las suites seleccionadas. |
| Integridad y permisos | Identidades, duplicados, payloads cifrados, referencias pendientes, accesos revocados y selección de registros ajenos. |
| PowerShell | Preparación de contratos e historiales, manifiestos, ACK de error e identidad de tabla incorrecta. |
| Actualizador | Orquestación con Docker simulado, conservación de `.env`/configuración, migraciones solicitadas y hashes. |
| Sintaxis y compilación | 756 archivos PHP revisados en la validación final, sintaxis PowerShell, vistas Blade y rutas. |
| Mantenibilidad | Código propio revisado con límite de 300 líneas por archivo. |

### 10.2 Lo que esta evidencia no demuestra

- Ejecución de Docker Desktop en la PC Windows del usuario.
- Instalación efectiva de 11.65.0 en producción.
- Carga de todos los registros y archivos del origen real.
- Configuración y prueba real del cliente Google o del correo saliente.
- Prueba de restauración de respaldo, MFA o recuperación autónoma.
- Resultado de una auditoría de seguridad o medición productiva de rendimiento.
- Aceptación formal de cada pantalla o formato de informe por el cliente.

### 10.3 Evidencia a añadir en el siguiente corte

Registrar versión instalada, fecha de aplicación, resultado de la actualización, ACK de cargas, cantidades conciliadas y pendientes, pruebas reales de acceso, aceptación de formatos y responsables de revisión. Si una comprobación no se realizó, debe quedar como no verificada.

## 11. Pendientes y próximos hitos

### 11.1 Orden de trabajo propuesto

| Prioridad | Hito | Resultado esperado | Condición de cierre |
| --- | --- | --- | --- |
| 1 | Verificar instalación y carga de 11.65.0 | Contratos y asociaciones visibles con resultado de ejecución. | ACK y revisión de errores de la base real. |
| 2 | Conciliar equipos, clientes e instituciones | Relaciones actuales coherentes y conflictos identificados. | Revisión de los pendientes, sin sustitución arbitraria. |
| 3 | Confirmar coberturas y planes | Vigencia y frecuencia propia de cada equipo contratado. | Validación de cantidades y fechas por el responsable del contrato. |
| 4 | Adaptar cronograma histórico AC | Visitas históricas relacionadas con su equipo/contrato/servicio. | Validar registros de origen y reglas de fechas/cumplimiento. |
| 5 | Completar contactos | Personas reales y relaciones correctas. | Fuente maestra identificada y adaptador probado. |
| 6 | Cerrar acceso y recuperación | Contraseña, Google configurado, recuperación y MFA según política aprobada. | Pruebas completas por rol y escenarios de pérdida de acceso. |
| 7 | Implementar respaldos configurables | Copias programadas y recuperables. | Política aprobada y restauración verificada en entorno aislado. |
| 8 | Completar evidencia histórica y firmas | Actividades, documentos y firmas vinculadas a su servicio. | Integridad, permisos y validación de cada fuente. |
| 9 | Revisar rendimiento y aceptación | Sistema usable con el volumen real. | Medición y revisión visual/funcional con usuarios. |
| 10 | Preparar salida productiva | Instalación, manuales y procedimiento operativo verificables. | Criterios de aceptación acordados y evidencia archivada. |

El orden puede ajustarse para adelantar seguridad o continuidad según la fecha de puesta en producción. No constituye un nuevo cronograma contractual ni asigna duraciones no acordadas.

### 11.2 Decisiones por confirmar

- Nombres definitivos y matriz final de roles.
- Política de MFA y método admitido.
- Procedimiento de recuperación de cuenta y del último administrador.
- Frecuencia, retención, destino y responsables de respaldo/restauración.
- Semántica de fechas y estados del cronograma histórico.
- Fuente maestra de contactos y correspondencias de personas.
- Criterios de aceptación del informe y de la firma de cada servicio.
- Carga y alcance de acciones Update, Erase y Seed.

## 12. Cómo mantener el informe en cada entrega

### 12.1 Convención recomendada

Conservar un informe por versión, por ejemplo:

`docs/avances/AVANCE-Maintenance-APP-v11.65.0-2026-10-24.md`

En una entrega posterior crear otro archivo con su versión y fecha. El documento anterior debe conservarse como evidencia del estado que describía. La generación automática de informes en cada actualización todavía no está implementada; esta sección fija el formato documental reutilizable.

### 12.2 Contenido que debe actualizarse siempre

1. Versión del código, fecha de corte y fuente revisada.
2. Cambios reales respecto de la entrega anterior.
3. Estado de instalación y validación en el entorno del usuario.
4. Dependencias efectivas del lockfile cuando cambien.
5. Seguridad implementada y controles que siguen pendientes.
6. Roles y permisos cuando cambien seeders o reglas de alcance.
7. Inventario y gráficos si se añaden, renombran o relacionan tablas.
8. Resultados de importación, sin incluir datos personales ni credenciales en el documento.
9. Evidencia de pruebas, límites y condiciones no verificadas.
10. Pendientes, decisiones y próximo hito.

### 12.3 Registro inicial de entregas

| Corte | Versión | Cambio principal | Evidencia de instalación |
| --- | --- | --- | --- |
| Anterior | 11.64.0 | Historiales de cliente/institución de equipos y resolución controlada. | No consultada para este informe. |
| Actual | 11.65.0 | Contratos D/DB, asociaciones por confirmar, resumen de pendientes y validación de correspondencias. | Bundle entregado; aplicación en la PC por verificar. |

### 12.4 Plantilla breve para el próximo cambio

```markdown
## Cambios de esta entrega

- Versión y fecha:
- Código revisado:
- Instalación confirmada en:
- Funciones nuevas implementadas:
- Funciones corregidas:
- Cambios de entidades o relaciones:
- Cambios de roles y seguridad:
- Configuración necesaria:
- Datos conciliados y pendientes:
- Pruebas ejecutadas y resultados:
- Límites de la verificación:
- Decisiones por aprobar:
- Próximo hito y criterio de cierre:
```

## 13. Fuentes técnicas revisadas

Las rutas son relativas a la raíz del proyecto. Sirven para mantener y contrastar este informe con el código.

| Tema | Fuentes principales |
| --- | --- |
| Versión y dependencias | `VERSION`, `composer.json`, `composer.lock`, `package.json`. |
| Servicios de ejecución | `compose.yaml`, `Dockerfile`, `docker/entrypoint.sh`. |
| Arquitectura y registro de módulos | `app/Providers/AppServiceProvider.php`, `app/Modules/*`. |
| Rutas de acceso | `routes/web.php`, `routes/modules/access.php`. |
| Sesión y estado de cuenta | `app/Http/Controllers/SessionController.php`, `app/Http/Middleware/EnsureUserIsActive.php`, `app/Modules/Access/Actions/CompleteLogin.php`. |
| Google | `app/Modules/Access/UI/GoogleController.php`, `Actions/ResolveGoogleAccount.php`, `Queries/GoogleProviderFactory.php`, `Configuration/GoogleSettings.php`. |
| Administración | `app/Providers/Filament/AdminPanelProvider.php`, `app/Models/User.php`. |
| Restricciones de usuarios | `app/Modules/User/UserAccess.php`, `app/Modules/User/UserData.php`. |
| Roles y permisos | `database/seeders/DatabaseSeeder.php`, `WorkflowSeeder.php`, seeders de permisos por módulo, `config/permission.php`. |
| Alcance de registros | `app/Modules/Workflow/Queries/VisibleRecords.php`, `MaintenancePlans/Queries/PlanQuery.php`, `Contracts/Queries/ContractQuery.php`. |
| Contratos y cobertura | `app/Modules/Contracts/Actions/SaveContract.php`, `SaveCoverage.php`, `Queries/Compliance.php`. |
| Carga de contratos | `app/Modules/DataManagement/Actions/StartContractImport.php`, `Jobs/ImportContractPackage.php`, `Import/ContractRecord.php`, `Import/ContractEquipmentRecord.php`. |
| Correspondencias y pendientes | `app/Modules/DataManagement/Support/MappingStore.php`, `Queries/OperationalReadiness.php`. |
| Modelo físico | `database/migrations/*.php`; nombres configurados de autorización en `config/permission.php`. |
| PDF y caducidad | `app/Modules/Reports/Actions/RenderPdfFile.php`, `UI/Controllers/TemplateTestPdfController.php`, `routes/console.php`, `config/report-pdf.php`. |
| Archivos y colas | `config/filesystems.php`, `config/queue.php`, `compose.yaml`. |
| Identidad visual | `config/identity.php`. |
| Validación de la entrega | `VALIDACION.md` del bundle 11.65.0, `tests/Feature/ContractDataImportTest.php` y suites relacionadas. |

La revisión de código permite documentar capacidades, estructura y restricciones. La aprobación del cliente y la conciliación de la base real deben adjuntarse como evidencia adicional a los próximos cortes.
