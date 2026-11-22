<?php

namespace App\Modules\DataManagement\Queries;

use Illuminate\Support\Facades\DB;

class OperationalReadiness
{
    public function execute(array $inventory): array
    {
        $equipment = DB::table('equipment')->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN client_id IS NULL THEN 1 ELSE 0 END) as missing_client')
            ->selectRaw('SUM(CASE WHEN institution_id IS NULL THEN 1 ELSE 0 END) as missing_institution')->first();
        $associations = DB::table('contract_equipment_sources as source');
        $pendingCoverage = (clone $associations)->whereNotNull('maintenance_contract_id')->whereNotNull('equipment_id')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('contract_equipment_coverages as coverage')
                ->whereColumn('coverage.maintenance_contract_id', 'source.maintenance_contract_id')
                ->whereColumn('coverage.equipment_id', 'source.equipment_id'))->count();
        $contactSource = collect($inventory['tables'] ?? [])->contains(fn ($table) =>
            ($table['proposed_entity'] ?? null) === 'contacts' && ($table['records_valid'] ?? 0) > 0);

        return [
            ['label' => 'Equipos sin cliente', 'count' => (int) $equipment->missing_client,
                'next' => 'Carga clientes e historiales y revisa assignment-results.json para resolver lo pendiente.'],
            ['label' => 'Equipos sin institución', 'count' => (int) $equipment->missing_institution,
                'next' => 'Carga centros e historiales. No se asigna una institución por similitud de nombre.'],
            ['label' => 'Contratos inactivos por revisar', 'count' => DB::table('maintenance_contracts')->where('active', false)->count(),
                'next' => 'Revisa los contratos importados y los desactivados manualmente antes de activarlos.'],
            ['label' => 'Asociaciones sin contrato o equipo resuelto', 'count' => (clone $associations)
                ->where(fn ($query) => $query->whereNull('maintenance_contract_id')->orWhereNull('equipment_id'))->count(),
                'next' => 'Revisa el resultado de contratos. Importa primero los padres y repite el paquete sin modificar sus identificadores.'],
            ['label' => 'Asociaciones que requieren cobertura', 'count' => $pendingCoverage,
                'next' => 'En Contratos → Equipos y cumplimiento confirma la vigencia individual de cada equipo.'],
            ['label' => 'Coberturas sin plan', 'count' => DB::table('contract_equipment_coverages as coverage')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('maintenance_plans as plan')
                    ->whereColumn('plan.contract_coverage_id', 'coverage.id'))->count(),
                'next' => 'Crea el plan con su frecuencia. Las visitas se generan desde el plan y se cumplen al cerrar el servicio.'],
            ['label' => 'Fuente maestra de contactos', 'count' => null,
                'next' => $contactSource ? 'Fuente detectada; falta validar sus campos antes de habilitar su carga.'
                    : 'No se detectó una tabla maestra identificada como Contactos. Las asociaciones R y X no incluyen los datos de la persona.'],
        ];
    }
}
