<?php

namespace App\Modules\DataManagement\Seed;

class SeedPlanning
{
    public function execute(SeedRecords $store, array $organization, array $equipment): array
    {
        $contracts = []; $visits = [];
        foreach ($organization['clients'] as $number => $client) {
            $contracts[$number] = $store->coded('maintenance_contracts', 'CTR-'.$number, [
                'number' => 'SEED-CONTRATO-'.$number, 'name' => 'SEED · Contrato de ejemplo '.$number,
                'client_id' => $client, 'active' => true, 'notes' => 'Datos ficticios de prueba.']);
        }
        foreach ($equipment as $number => $id) {
            $clientNumber = $number === 3 ? 2 : 1;
            $first = today()->startOfMonth();
            $end = $first->copy()->addMonthsNoOverflow(11);
            $coverage = $store->keep('contract_equipment_coverages', [
                'maintenance_contract_id' => $contracts[$clientNumber], 'equipment_id' => $id,
            ], ['first_month' => $first->format('Y-m'), 'end_month' => $end->format('Y-m'),
                'requirements' => 'SEED · Cuatro revisiones trimestrales de ejemplo.']);
            $plan = $store->coded('maintenance_plans', 'PLAN-'.$number, [
                'name' => 'SEED · Plan trimestral '.$number, 'equipment_id' => $id, 'technician_id' => $store->actor,
                'contract_coverage_id' => $coverage, 'service_type' => 'Mantenimiento preventivo',
                'first_date' => $first->format('Y-m-d'), 'first_month' => $first->format('Y-m'),
                'end_date' => $end->copy()->endOfMonth()->format('Y-m-d'), 'end_month' => $end->format('Y-m'),
                'interval_value' => 3, 'interval_unit' => 'months', 'interval_months' => 3,
                'schedule_version' => 1, 'schedule_precision' => 'month', 'expected_visits' => 4, 'active' => true]);
            for ($sequence = 1; $sequence <= 4; $sequence++) {
                $date = $first->copy()->addMonthsNoOverflow(($sequence - 1) * 3);
                $visit = $store->keep('maintenance_visits', ['maintenance_plan_id' => $plan, 'sequence' => $sequence], [
                    'scheduled_for' => $date->format('Y-m-d'), 'scheduled_month' => $date->format('Y-m'),
                    'schedule_precision' => 'month', 'technician_id' => $store->actor]);
                if ($sequence === 1) { $visits[$number] = $visit; }
            }
        }
        return $visits;
    }
}
