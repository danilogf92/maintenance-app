<?php

namespace App\Modules\DataManagement\Seed;

use App\Modules\ReportTemplates\Configuration\Blocks;
use App\Modules\TechnicalReports\Actions\CaptureReport;
use App\Modules\TechnicalReports\Models\TechnicalReport;
use Illuminate\Support\Facades\DB;

class SeedWorkflow
{
    public function execute(SeedRecords $store, array $organization): void
    {
        $equipment = [];
        foreach ([1 => 'Monitor', 2 => 'Bomba de infusión', 3 => 'Simulador'] as $number => $name) {
            $parent = $number === 3 ? 2 : 1;
            $equipment[$number] = $store->coded('equipment', 'EQ-'.$number, [
                'name' => 'SEED · '.$name, 'client_id' => $organization['clients'][$parent],
                'institution_id' => $organization['institutions'][$parent], 'brand_id' => $organization['brand'],
                'equipment_model_id' => $organization['models'][$number], 'serial' => 'SEED-SERIE-'.$number,
                'brand' => 'SEED · Marca de ejemplo', 'model' => 'SEED · Modelo '.$number,
                'status' => $number === 2 ? 'maintenance' : 'operational', 'location' => 'SEED · Área de prueba']);
        }
        $visits = app(SeedPlanning::class)->execute($store, $organization, $equipment);
        $template = $store->keep('report_templates', ['name' => 'SEED · Informe técnico'], [
            'description' => 'Plantilla para los datos de ejemplo.', 'definition' => Blocks::defaults()]);
        $version = $store->keep('report_template_versions', ['report_template_id' => $template, 'number' => 1], [
            'definition' => Blocks::defaults(), 'created_by' => $store->actor]);
        if ($store->isNew('report_templates', $template)) {
            DB::table('report_templates')->where('id', $template)->update(['published_version_id' => $version]);
        }
        $protocol = $this->protocol($store);
        $engineer = $store->coded('field_engineers', 'ING-1', ['name' => 'SEED · Ingeniero de ejemplo',
            'initials' => 'SEED', 'source_table' => 'SEED', 'source_id' => 'SEED-ING-1',
            'source_hash' => hash('sha256', 'SEED-ING-1'), 'source_payload' => $store->encrypted(['origin' => 'local_seed'])]);
        foreach ($equipment as $number => $id) {
            $parent = $number === 3 ? 2 : 1;
            $ticket = $store->coded('tickets', 'TK-'.$number, ['equipment_id' => $id, 'technician_id' => $store->actor,
                'subject' => 'SEED · Atención de ejemplo '.$number, 'description' => 'Caso ficticio para probar el sistema.',
                'origin' => 'internal', 'status' => $number === 1 ? 'resolved' : ($number === 2 ? 'in_progress' : 'open'),
                'priority' => $number === 2 ? 'high' : 'normal', 'opened_at' => now(),
                'requester_contact_id' => $organization['contacts'][$parent], 'maintenance_visit_id' => $visits[$number]]);
            $store->keep('ticket_field_engineer', ['ticket_id' => $ticket, 'source_assignment_id' => 'SEED-ASIG-'.$number], [
                'field_engineer_id' => $engineer]);
            $service = $store->coded('services', 'SV-'.$number, ['ticket_id' => $ticket, 'technician_id' => $store->actor,
                'service_date' => today()->format('Y-m-d'), 'service_type' => 'Mantenimiento preventivo',
                'status' => $number === 1 ? 'completed' : ($number === 2 ? 'in_progress' : 'draft'),
                'summary' => 'SEED · Servicio de ejemplo.', 'recommendations' => 'SEED · Programar la siguiente revisión.',
                'field_engineer_id' => $engineer, 'field_engineer_basis' => 'local_seed']);
            $application = $store->keep('service_protocol_applications', ['service_id' => $service, 'maintenance_protocol_id' => $protocol['id']], [
                'created_by' => $store->actor, 'snapshot' => $store->encrypted(['code' => 'SEED-PR-1',
                    'name' => 'SEED · Revisión general', 'version' => '1', 'step_count' => 2,
                    'source_hash' => hash('sha256', 'SEED-PR-1'), 'origin' => 'local_seed'])]);
            foreach ($protocol['steps'] as $position => $step) {
                $store->coded('activities', 'AC-'.$number.'-'.$position, ['service_id' => $service,
                    'description' => $position === 1 ? 'SEED · Inspección visual.' : 'SEED · Verificación funcional.',
                    'result' => $number === 1 ? 'SEED · Conforme en el caso de prueba.' : null, 'photos' => [],
                    'protocol_application_id' => $application, 'protocol_step_id' => $step, 'protocol_include_in_report' => true,
                    'protocol_snapshot' => $store->encrypted(['protocol_name' => 'SEED · Revisión general', 'protocol_code' => 'SEED-PR-1',
                        'version' => '1', 'step_number' => $position, 'position' => $position, 'origin' => 'local_seed',
                        'type' => 'Inspección', 'range' => null, 'include_in_report' => true,
                        'instruction' => $position === 1 ? 'Inspección visual' : 'Verificación funcional',
                        'report_text' => $position === 1 ? 'Inspección visual' : 'Verificación funcional'])]);
            }
            $store->coded('service_components', 'COMP-'.$number, ['service_id' => $service,
                'component_type' => 'SEED · Componente de ejemplo', 'description' => 'SEED · Accesorio de prueba',
                'serial_number' => 'SEED-COMP-SERIE-'.$number, 'quantity' => '1', 'state' => 'SEED · Conforme']);
            $store->coded('service_recommendations', 'REC-'.$number, ['service_id' => $service,
                'text' => 'SEED · Recomendación de ejemplo vinculada a la atención.', 'author' => 'SEED · Autor de prueba']);
            $report = $store->coded('technical_reports', 'IT-'.$number, ['service_id' => $service,
                'report_template_id' => $template, 'title' => 'SEED · Informe técnico '.$number,
                'snapshot' => $store->encrypted([]), 'revision' => 1]);
            if ($store->isNew('technical_reports', $report)) {
                app(CaptureReport::class)->execute(TechnicalReport::findOrFail($report));
            }
        }
    }

    private function protocol(SeedRecords $store): array
    {
        $payload = $store->encrypted(['origin' => 'local_seed', 'example' => true]);
        $id = $store->keep('maintenance_protocols', ['source_id' => 'SEED-PR-1'], [
            'code' => 'SEED-PR-1', 'name' => 'SEED · Revisión general', 'version' => '1',
            'is_obsolete' => false, 'source_hash' => hash('sha256', 'SEED-PR-1'), 'source_payload' => $payload]);
        $steps = [];
        foreach ([1 => 'Inspección visual', 2 => 'Verificación funcional'] as $position => $instruction) {
            $steps[$position] = $store->keep('maintenance_protocol_steps', ['source_id' => 'SEED-PASO-'.$position], [
                'parent_source_id' => 'SEED-PR-1', 'maintenance_protocol_id' => $id, 'position' => $position,
                'step_number' => $position, 'instruction' => 'SEED · '.$instruction, 'report_text' => 'SEED · '.$instruction,
                'include_in_report' => true, 'source_hash' => hash('sha256', 'SEED-PASO-'.$position), 'source_payload' => $payload]);
        }
        return compact('id', 'steps');
    }
}
