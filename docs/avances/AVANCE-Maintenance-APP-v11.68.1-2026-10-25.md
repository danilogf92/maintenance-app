# Avance v11.68.1 · 25 de octubre de 2026

## Objetivo y comportamiento

Cargar los centros y contratos rechazados por identidad incompleta y facilitar una nueva ejecución que procese también LB/OE/WB. Una etiqueta técnica provisional por ID Ninox identifica los datos que requieren revisión. Nunca se presenta como nombre o número contractual confirmado. Los contratos nuevos se crean inactivos, sin inferir vigencia, cobertura o visitas.

El inventario recibido es una fotografía anterior a esta nueva ejecución: no se puede afirmar que la base del usuario haya cambiado desde este entorno. El resultado de la operación local es la evidencia de los conteos finales.

## Arquitectura y seguridad

Se conserva Laravel, Livewire, Filament y la cola database/data-imports. La operación usa los mismos bloqueos, permisos, protección de cuenta, lotes, transacciones y puntos de continuación. No se incorporan migraciones, roles, MFA ni cambios de autenticación. El comando solo acepta SuperAdmin activo y conserva las autorizaciones del flujo normal. Los originales permanecen cifrados en data_source_records. Los cambios externos o números ocupados continúan como conflictos, sin mezclar identidades por nombre.

Los valores válidos del contrato se mantienen aunque el otro campo esté incompleto. El reintento del mismo origen no duplica; las correcciones locales se conservan. Un cambio posterior en el JSON requiere revisar el conflicto. Para LB/OE/WB no se crean servicios ficticios: la referencia debe identificar de forma inequívoca una bitácora existente.

## Código y mantenimiento

| Archivo | Responsabilidad |
| --- | --- |
| app/Modules/DataManagement/Import/ImportIdentity.php | Validación y etiquetas provisionales; avisos de identidad pendiente. |
| app/Modules/DataManagement/Import/CatalogRecord.php | Carga B conservando política estricta de clientes A. |
| app/Modules/DataManagement/Import/ContractRecord.php | Contratos inactivos, campos válidos y notas de revisión. |
| app/Modules/DataManagement/Jobs/ImportContractPackage.php | Compatibilidad con advertencias estructuradas en el flujo antiguo. |
| app/Console/Commands/ImportPendingData.php | Selección autorizada de actor y arranque del flujo normal. |
| CargarPendientes.cmd | Entrada Windows mediante Docker Compose. |
| tests/Feature/ImportPendingDataTest.php | Carga conjunta, cifrado, repetición y límites de acceso. |

El diseño administrativo no cambia. Los respaldos configurables siguen fuera de esta actualización. Actualizar.cmd no crea respaldos ni borra datos; la carga se inicia expresamente con el botón o comando.

## Validación

62 pruebas principales y 370 aserciones correctas, más 1 prueba adicional del flujo antiguo con 4 aserciones correctas. Cubren B/D/LB/OE/WB juntos, IDs de los 5 centros y 6 contratos observados con datos de prueba, reintentos, cifrado, ediciones locales, números ocupados, actores no autorizados, operación ocupada, lotes y continuación. Son pruebas aisladas con SQLite, no una ejecución contra los JSON privados del usuario.

La prueba adicional verifica que las nuevas advertencias no interrumpan la importación antigua de contratos. Se comprueban sintaxis, cachés, límite de 300 líneas y hashes del paquete al empaquetar. No se ejecuta PowerShell/Windows/Docker Desktop en este entorno.

## Aclaración del auditor

relaciones.csv contiene excepciones, no una fila por cada vínculo correcto. La interpretación anterior de que marcaba erróneamente todas las relaciones como vacías era incorrecta. Esta versión no modifica ese algoritmo.
