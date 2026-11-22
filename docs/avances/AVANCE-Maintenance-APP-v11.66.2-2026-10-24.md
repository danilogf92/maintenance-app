# Avance v11.66.2 · 24 de octubre de 2026

Seed de datos pasa de exportar los registros existentes a crear directamente datos de ejemplo relacionados en la base.
El resumen registra creados y existentes. La carga es transaccional y repetible mediante claves SEED-.
Se conservan las fichas existentes y el SuperAdmin protegido. No se crean credenciales compartidas ni cuentas SuperAdmin adicionales.
Se incluyen catálogos, organización, contactos, equipos, contratos, planificación, atención técnica, protocolos e informes de ejemplo.
No se simulan adjuntos, firmas o importaciones reales de Ninox.
El actualizador deja de ejecutar la limpieza automática de demostraciones.

## Dónde modificar

- Seed/SeedRecords.php: inserción sin sobrescritura y claves estables.
- Seed/SeedOrganizations.php: clientes, centros, contactos, cuentas y catálogos.
- Seed/SeedPlanning.php: contratos, coberturas, planes y visitas.
- Seed/SeedWorkflow.php: equipos, atención técnica, protocolos e informes.
- Operations/SeedDataset.php: transacción, contexto y resumen.

Las rutas anteriores son relativas a app/Modules/DataManagement.

## Verificación

Revisión estática e integridad del paquete. Se añadieron pruebas funcionales, pendientes de ejecución porque el entorno no dispone de PHP/Docker. Validar el primer Seed en la instalación y revisar su resultado; repetir debe informar existentes sin duplicar.
