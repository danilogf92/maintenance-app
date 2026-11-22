# Avance · v11.67.0 · 25 de octubre de 2026

## Resultado previsto

Importar el contenido técnico LB/OE/WB y consultarlo desde su servicio y en informes nuevos. Separar la carga en trabajos con avance persistido, de modo que una interrupción no obligue a repetir toda la ejecución.

```mermaid
flowchart TB
    K["Bitácora K"] --> LB["Actividades y hallazgos LB"]
    K --> OE["Componentes OE"]
    K --> WB["Recomendaciones WB"]
    LB --> R["Informe nuevo"]
    OE --> R
    WB --> R
    classDef done fill:#DCFCE7,stroke:#15803D,color:#14532D
    class K,LB,OE,WB,R done
```

Verde significa implementado y probado en el entorno de desarrollo; no acredita la carga de todos los registros de la instalación.

## Entidades

| Tabla | Función |
| --- | --- |
| activities | Actividad y hallazgo de LB asociados al servicio existente. |
| service_components | Datos de cada componente recibido de OE. |
| service_recommendations | Texto y autor de WB, separados del texto local de la ficha del servicio. |
| service_detail_imports | Identidad externa, padre, payload cifrado, destino y huellas para detectar conflictos. |
| service_detail_files | Original privado, vista previa, integridad y estado de cada adjunto. |

Las cuatro últimas tablas son nuevas. No se reutilizan IDs externos como claves primarias locales. Una referencia pendiente permanece identificable sin inventar padre.

## Seguridad y conservación

- Autorización SuperAdmin al iniciar y continuar; autorización renovada en cada lote.
- Identidad protegida y usuario activo comprobados antes de ejecutar.
- Datos, punto de avance y siguiente trabajo de cola guardados en la misma conexión/transacción.
- Transacción por lote y marcador de secuencia contra repetición de trabajos antiguos.
- Datos del origen congelados en privado; archivos comprobados al copiarlos.
- Payload de detalles cifrado y accesos a originales limitados al servicio autorizado.
- Ediciones locales e informes previos conservados; conflictos explícitos.
- Continuaciones invalidadas por cambio de versión u operación posterior que altere su contexto.

## Estructura de mantenimiento

| Ruta relativa al proyecto | Responsabilidad |
| --- | --- |
| app/Modules/DataManagement/Batch/ | Preparación, ventanas de lectura, lotes, finalización y continuación. |
| app/Modules/DataManagement/ServiceDetails/ | Campos documentados, adjuntos e importación de LB/OE/WB. |
| app/Modules/DataManagement/Jobs/ProcessImportBatch.php | Trabajo de cola, bloqueo, secuencia y autorización. |
| app/Modules/Services/UI/ServiceDetailsPanel.php | Consulta de componentes, recomendaciones y adjuntos. |
| app/Modules/TechnicalReports/Queries/ServiceDetailData.php | Datos de componentes/recomendaciones para un informe nuevo. |
| scripts/service-photo-preview.py | Vista previa sin modificar el original. |
| data/tools/revisar-datos-v1/ | Auditor de solo lectura actualizado. |

El tamaño normal del lote está en Batch/RunImportBatch.php, llamada a SnapshotReader::window. Los protocolos se mantienen como etapa conjunta por su validación recíproca. No cambiar el lote sin revisar tiempos y tamaño de adjuntos.

## Pendientes fuera de esta entrega

Repuestos instalados, contactos y firmas históricas, documentación integral, cronograma histórico y demás fuentes sin adaptador. Las coberturas requieren vigencia confirmada. No se anuncia una nueva implementación de MFA, recuperación o respaldos.

## Verificación

Consultar VALIDACION.md: pruebas funcionales con PHP 8.3 y base SQLite aislada, pruebas del auditor y comprobación de integridad. Docker Desktop, PowerShell en Windows, volumen real de Ninox y tiempos de producción deben comprobarse en la instalación.
