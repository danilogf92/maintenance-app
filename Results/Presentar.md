# Maintenance APP
## Avance visual para Corpomédica

**Danilo-Tech · 24 de octubre de 2026 · Reunión de 40 minutos**

🟢 **Realizado en el código** · 🟠 **Falta desarrollar o cerrar**

El verde no confirma que todos los datos estén cargados ni que la versión esté instalada. En el último gráfico, naranja también identifica trabajo pendiente de revisión y aceptación.

**Uso:** 10 gráficos, 4 minutos por gráfico: 1 minuto de explicación, 2 de ejemplo o recorrido y 1 de conversación. Si no hay aplicación disponible, utilizar un caso hipotético.

---

## 01 · El objetivo

**00–04 min · Toda la historia del equipo en un mismo lugar.**

```mermaid
flowchart TB
    cliente["Cliente"] --> equipo["EQUIPO"]
    centro["Centro médico"] --> equipo
    equipo --> contrato["Contrato y cobertura"]
    equipo --> atencion["Atenciones técnicas"]
    contrato --> plan["Mantenimiento previsto"]
    atencion --> informe["Informe técnico"]
    plan --> atencion
    class cliente,centro,equipo,contrato,atencion,plan,informe realizado
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Seguir un equipo conocido: dónde está, qué cobertura tiene y qué atención recibió.

---

## 02 · La ficha del equipo

**04–08 min · Identificación, ubicación e historial.**

```mermaid
flowchart TB
    fabricante["Fabricante"] --> marca["Marca"]
    marca --> modelo["Modelo"]
    modelo --> equipo["Ficha del equipo"]
    cliente["Propietario actual"] --> equipo
    centro["Ubicación actual"] --> equipo
    equipo --> historia["Historial de propietarios y ubicaciones"]
    equipo -.-> documentos["Documentación integral"]
    equipo -.-> contactos["Contactos directos del equipo"]
    class fabricante,marca,modelo,equipo,cliente,centro,historia realizado
    class documentos,contactos pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Mostrar qué sucede cuando el equipo cambia de propietario o ubicación.

---

## 03 · Una atención de principio a fin

**08–12 min · La solicitud y el trabajo realizado quedan relacionados.**

```mermaid
flowchart TB
    equipo["Equipo"] --> ticket["Solicitud de atención"]
    ticket --> asignacion["Asignación técnica"]
    asignacion --> servicio["Servicio realizado"]
    servicio --> actividades["Actividades y hallazgos"]
    servicio --> informe["Informe técnico"]
    actividades --> informe
    servicio -.-> repuestos["Repuestos instalados"]
    class equipo,ticket,asignacion,servicio,actividades,informe realizado
    class repuestos pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Recorrer el caso de un equipo que necesita revisión. La carga histórica sigue por completar.

---

## 04 · Cómo se documenta la revisión

**12–16 min · Un protocolo organiza el trabajo y conserva su evidencia.**

```mermaid
flowchart TB
    protocolo["Protocolo de mantenimiento"] --> pasos["Pasos de revisión"]
    pasos --> archivos["Archivos del protocolo"]
    protocolo --> aplicacion["Aplicación al servicio"]
    servicio["Servicio técnico"] --> aplicacion
    aplicacion --> resultado["Actividades y resultados"]
    pasos --> resultado
    resultado --> historia["Contexto conservado de la revisión"]
    class protocolo,pasos,archivos,aplicacion,servicio,resultado,historia realizado
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Explicar una revisión por pasos. Existen registros históricos cuyo protocolo padre falta resolver.

---

## 05 · El informe para el cliente

**16–20 min · El informe reúne la información de la atención.**

```mermaid
flowchart TB
    plantilla["Plantilla configurable"] --> version["Versiones de la plantilla"]
    plantilla --> informe["Informe técnico"]
    servicio["Datos del servicio"] --> informe
    informe --> generacion["Generación del PDF"]
    generacion --> vista["Vista previa temporal"]
    servicio -.-> firma["Firma nueva de cada atención"]
    class plantilla,version,informe,servicio,generacion,vista realizado
    class firma pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Revisar qué debe contener el informe. El circuito de firmas está pendiente.

---

## 06 · Contratos y visitas

**20–24 min · Programar una visita y cumplirla son momentos distintos.**

```mermaid
flowchart TB
    contrato["Contrato"] --> asociacion["Equipos asociados recibidos"]
    asociacion --> revision["Confirmación de condiciones"]
    revision --> cobertura["Cobertura por equipo"]
    cobertura --> plan["Plan de mantenimiento"]
    plan --> visita["Visita prevista"]
    visita --> ticket["Solicitud de atención"]
    ticket --> servicio["Servicio completado"]
    historico["Importación del cronograma histórico"] -.-> visita
    class contrato,asociacion,revision,cobertura,plan,visita,ticket,servicio realizado
    class historico pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Usar dos equipos con vigencias diferentes. Confirmar quién valida las condiciones reales.

---

## 07 · Quién puede hacer qué

**24–28 min · Cada persona trabaja con los permisos de su función.**

```mermaid
flowchart TB
    acceso["Cuenta de usuario"] --> permisos["Rol y permisos"]
    permisos --> tecnico["Técnico"]
    permisos --> admin["Administrador"]
    permisos --> ceo["Dirección"]
    tecnico --> trabajo["Registrar trabajo autorizado"]
    admin --> gestion["Organizar la operación"]
    ceo --> consulta["Consultar y supervisar"]
    super["SuperAdmin"] --> plataforma["Administración global"]
    plataforma --> permisos
    class acceso,permisos,tecnico,admin,ceo,trabajo,gestion,consulta,super,plataforma realizado
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Relacionar los perfiles con personas de la empresa. Dirección no implica un tablero ejecutivo terminado.

---

## 08 · Acceso y protección

**28–32 min · Las protecciones disponibles y las que falta completar.**

```mermaid
flowchart TB
    usuario["Usuario"] --> clave["Correo y contraseña"]
    usuario --> google["Google: requiere configuración"]
    clave --> control["Cuenta activa y permisos"]
    google --> control
    control --> sistema["Acceso autorizado"]
    control -.-> mfa["Segundo factor propio"]
    usuario -.-> recuperacion["Recuperación de contraseña y cuenta"]
    sistema -.-> respaldo["Respaldos configurables y restauración"]
    class usuario,clave,google,control,sistema realizado
    class mfa,recuperacion,respaldo pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Acordar responsables y necesidades de acceso. Respaldos y recuperación siguen pendientes.

---

## 09 · De Ninox al nuevo sistema

**32–36 min · Cada carga debe dejar un resultado que se pueda revisar.**

```mermaid
flowchart TB
    origen["Archivos de Ninox"] --> importar["Importar datos"]
    importar --> validacion["Validación de registros"]
    validacion --> carga["Carga de fuentes adaptadas"]
    carga --> resumen["Resumen e historial"]
    validacion --> errores["Errores y conflictos para revisar"]
    sinadaptar["Fuentes sin adaptador"] -.-> desarrollo["Adaptación pendiente"]
    borrar["Borrar datos"] --> conservar["Conservar Danilo SuperAdmin"]
    seed["Seed"] --> prueba["Preparar datos de prueba"]
    class origen,importar,validacion,carga,resumen,errores,borrar,conservar,seed,prueba realizado
    class sinadaptar,desarrollo pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Mostrar un resumen real si está disponible. Los tres botones corresponden a lo informado en v11.66.0.

---

## 10 · Lo que falta cerrar

**36–40 min · Priorizar los pendientes con el cliente.**

```mermaid
flowchart TB
    datos["DATOS"] --> conciliar["Conciliar propietarios, centros y contactos"]
    datos --> historico["Completar cronograma y evidencia histórica"]
    operacion["OPERACIÓN"] --> repuestos["Repuestos instalados"]
    operacion --> documentos["Documentación integral de equipos"]
    operacion --> firmas["Firmas por atención"]
    seguridad["SEGURIDAD Y CONTINUIDAD"] --> acceso["MFA y recuperación"]
    seguridad --> copias["Respaldos configurables"]
    cierre["VALIDACIÓN CON USUARIOS"] --> verificar["Comprobar instalación y recorridos reales"]
    cierre --> aceptar["Aceptar formatos y resultados"]
    class datos,conciliar,historico,operacion,repuestos,documentos,firmas,seguridad,acceso,copias,cierre,verificar,aceptar pendiente
    classDef realizado fill:#DCFCE7,stroke:#15803D,color:#14532D,stroke-width:2px
    classDef pendiente fill:#FFEDD5,stroke:#C2410C,color:#7C2D12,stroke-width:2px
```

**Para explicar:** Elegir prioridades, responsables y próximos resultados verificables.

---

**Base del avance:** informe técnico v11.65.0. Gestión general de datos: funciones informadas para v11.66.0, sin una nueva revisión integral de su código ni confirmación de instalación. Los gráficos son resúmenes para el cliente; sus flechas muestran relaciones o recorridos de trabajo, no claves de base de datos.
