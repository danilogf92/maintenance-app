# Maintenance APP — Prueba de lectura de datos · 0.1

## Instalación en el proyecto

El bundle completo instala este lector en la carpeta data del proyecto. Actualizar.cmd prepara configuracion.ini y correspondencias.json a partir de sus plantillas .example, únicamente cuando faltan. Las siguientes actualizaciones conservan las rutas y correspondencias que hayas modificado. El lector también prepara esos archivos al ejecutarse si todavía no existen.

## Uso

1. Aplica el bundle completo usando Actualizar.cmd con la ruta de tu proyecto.
2. Abre `configuracion.ini` y cambia únicamente la ruta:

```ini
dir="C:\Users\danil\OneDrive\Documentos\DevelopmentDanilo\ninox-app\storage\app\ninox\files"
```

La ruta debe ser la carpeta principal que contiene `1 Equipos`, `2 Bitácora Servicio`, `Otros`, etc. También se permite señalar una sola entidad o directamente su carpeta DataSanitized. Conserva las comillas. No es necesario duplicar las barras de Windows.

3. Ejecuta `LeerDatos.cmd` con doble clic o desde CMD:

```cmd
LeerDatos.cmd
```

Usa PowerShell de Windows y funciona independientemente del contenedor de Maintenance APP. Los resultados se guardan en `data/resultado/ID_EJECUCION/` dentro del proyecto. El archivo `diagnostico-ID_EJECUCION.zip` reúne la información para compartirla.

## Resultado

- `carpetas.json`: inventario de tablas y subtablas con su ruta DataSanitized, campos detectados, registros válidos/inválidos, archivos, tamaños y entidad propuesta.
- `carpetas.md`: lista legible para revisar qué carpetas se encontraron.
- `errors.json`: errores y observaciones de lectura, con carpeta/archivo y posición cuando corresponde.
- `status.json`: resultado de la ejecución y cantidades de errores/advertencias.
- `ack.json`: constancia de lo leído. Indica expresamente que no hubo importación y que falta seleccionar las entidades.

Envíame el ZIP de diagnóstico y dime qué tablas quieres importar. El ZIP contiene los inventarios y diagnósticos; los adjuntos originales permanecen en su lugar.

## Correspondencias

Hay un único archivo `correspondencias.json` que relaciona el nombre de origen con la tabla del desarrollo. Se conservan todas las equivalencias en este archivo. Los nombres se comparan ignorando mayúsculas, acentos, separadores y numeración inicial; esta normalización solo sirve para mostrar una propuesta, no modifica registros ni ejecuta importaciones.

Las tablas sin correspondencia se incluyen igualmente con `proposed_entity: null`, y una observación `mapping_missing`. Todas las tablas se generan con `import: false` para elegirlas después. Las carpetas detectadas no se agregan ni se borran del archivo de correspondencias automáticamente.

## Qué se lee

Se buscan carpetas llamadas exactamente `DataSanitized`, incluidas las que estén dentro de `Subtablas`. Se omiten DataFull, DataSanitizedBasic y los enlaces/puntos de unión. No se sustituyen por otras versiones del origen cuando falta DataSanitized.

Se usa el primer formato disponible, en este orden:

1. `DataSanitized/export/records.jsonl`
2. `DataSanitized/records.jsonl`
3. `DataSanitized/export/records.json`
4. `DataSanitized/records.json`
5. JSON individuales en `DataSanitized/records/`

Así no se cuentan dos veces las copias de registros del export y los JSON individuales. El inventario de archivos sí conserva todas sus rutas para conocer la estructura real. Los adjuntos se cuentan dentro de DataSanitized/files; archivos que estén fuera de DataSanitized no se consideran parte de esta prueba.

Los JSONL se leen línea por línea. Se detectan JSON inválidos e identificadores repetidos. Solo se guardan nombres de campos, identificadores de tabla, rutas, tamaños y cantidades; no se incluyen los valores completos de los registros ni el contenido de fotografías/PDF.

## Alcance de esta prueba

Es un inventario local. Todavía no incorpora los botones administrativos Update, Erase o Seed, ni aplica operaciones sobre la base de datos. Sus ACK no se deben interpretar como confirmaciones de importación. Cada ejecución tiene su propia carpeta y no sobrescribe los diagnósticos anteriores.

## Código y verificación

- LeerDatos.ps1: coordina lectura y resultados.
- scripts/Configuration.ps1: lee la ruta y las correspondencias sin ejecutar expresiones del archivo de configuración.
- scripts/Discovery.ps1: encuentra DataSanitized y enumera sus archivos.
- scripts/Inventory.ps1: cuenta y valida registros; genera metadatos.
- scripts/Diagnostics.ps1: escribe estado, errores y ACK.

Prueba funcional ejecutada con PowerShell 7.5.4 en Linux: origen real de Protocolos con 55 protocolos, 675 pasos y 189 adjuntos; subtablas, preferencia JSONL sin duplicados, JSON individual, origen directo DataSanitized, repetición, ZIP de diagnóstico, tabla sin correspondencia, JSON dañado, ID repetido, configuración/ruta incorrecta, origen vacío, conservación del origen y exclusión de valores originales en los resultados. Se usa sintaxis compatible con PowerShell 5.1; CMD y Windows no se ejecutaron aquí.

## Corrección 11.61.2

Cálculo de tamaños mediante acceso explícito a las claves de los archivos, compatible con Windows PowerShell 5.1. Se elimina Measure-Object sobre diccionarios (solo admitido desde PowerShell 6). Los errores de inventario de una tabla se registran en errors.json y ACK y se continúa con las siguientes. Las rutas y correspondencias configuradas se conservan.

## Actualización 11.65.0: contratos desde la carpeta de datos

La actualización prepara `D` (Contratos) y `DB` (Equipos Asociados a Contrato) desde la ruta de `data/configuracion.ini`. Para repetir la preparación usa `data/PrepararContratos.cmd`. Admin → Gestión de datos → Carga de datos → Cargar contratos y equipos envía la importación a la cola `data-imports`.

Se importan número y nombre originales; el cliente se resuelve por su ID de origen en A. Los contratos nuevos quedan inactivos para revisión. No se deducen fechas de `duration`, `duration_days` o del cronograma: esos valores se conservan cifrados junto con el registro original. Si falta número o nombre, se rechaza el registro en lugar de inventarlo. Un número ocupado se reporta como conflicto, sin fusionar por nombre o número.

DB se conserva en `contract_equipment_sources`, separado de `contract_equipment_coverages`: una asociación no acredita vigencia contractual. Activa el contrato revisado y abre Equipos y cumplimiento. En cada equipo importado pulsa Definir cobertura de este equipo, confirma sus meses y guarda; después crea su plan con frecuencia y compromiso propios. No se crean visitas durante la importación. Si cambia el origen, el paquete repetido no sobrescribe datos locales. Una referencia antes ausente puede resolverse al repetir el mismo paquete después de importar su padre.

El resumen de Gestión de datos muestra cantidades actuales: equipos sin cliente/institución, contratos inactivos, asociaciones sin padres, asociaciones por cubrir y coberturas sin plan. No confunde registros preparados con registros importados. Los resultados de cada carga conservan ACK, estado y errores descargables. La carga de contratos requiere tanto gestión de datos como gestión de contratos; el worker vuelve a verificar permisos.

Si una correspondencia antigua de Equipos Asociados a Contrato apunta directamente a `contract_equipment_coverages`, cámbiala explícitamente a `contract_equipment_sources` y repite PrepararContratos. No se sobrescriben correspondencias personalizadas. Nombres equivalentes con destinos contradictorios se rechazan.

Pendiente de validar con datos reales: tabla maestra de contactos (R/X son asociaciones), fechas/unidades del cronograma AC, documentos y otros adaptadores. Update destructivo, Erase y Seed siguen deshabilitados; esta carga inicial no borra datos. El calendario, la frecuencia por equipo y el cumplimiento al completar servicios ya existían y se conservan.
