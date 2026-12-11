<?php

namespace App\Modules\Services\UI\Controllers;

use App\Modules\Services\Configuration\Fields;
use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;

class ServiceReportController
{
    public function __invoke(int $service)
    {
        $record = VisibleRecords::query('services')->with('technician')->findOrFail($service);
        $ticket = Permissions::allows('tickets') && $record->ticket_id
            ? VisibleRecords::query('tickets')->find($record->ticket_id) : null;
        $equipment = $ticket && Permissions::allows('equipment') && $ticket->equipment_id
            ? VisibleRecords::query('equipment')->find($ticket->equipment_id) : null;
        if ($equipment && Permissions::allows('clients')) {
            $equipment->load('client');
        }
        $institution = $equipment && Permissions::allows('institutions') ? $equipment->institution : null;
        $activities = Permissions::allows('activities')
            ? VisibleRecords::query('activities')->where('service_id', $record->id)->orderBy('id')->get() : null;
        $protocols = Permissions::allows('maintenance_protocols')
            ? $record->protocolApplications()->orderBy('id')->get() : null;
        $components = $record->components()->orderBy('id')->get();
        $componentFiles = DB::table('service_detail_files as f')->join('service_detail_imports as i', 'i.id', '=', 'f.service_detail_import_id')
            ->where('i.service_id', $record->id)->where('i.entity', 'service_components')->where('f.status', 'ready')
            ->orderBy('f.id')->get(['f.id', 'f.name', 'i.record_id'])->groupBy('record_id');
        $recommendations = $record->recommendationEntries()->orderBy('id')->get();
        $signatures = DB::table('service_signatures')->where('service_id', $record->id)->orderBy('id')->get();
        $signatureFiles = DB::table('service_detail_files as f')->join('service_detail_imports as i', 'i.id', '=', 'f.service_detail_import_id')
            ->where('i.service_id', $record->id)->where('i.source_table', 'SC')->where('f.status', 'ready')
            ->orderBy('f.id')->get(['f.id', 'f.name', 'i.record_id'])->groupBy('record_id');
        $parts = DB::table('service_parts')->where('service_id', $record->id)->orderBy('id')->get();
        $documents = $record->documents()->orderBy('kind')->get();
        $origin = $record->ninoxImport?->payload ?? [];
        $activityFiles = $activities?->isNotEmpty()
            ? DB::table('service_detail_files as f')->join('service_detail_imports as i', 'i.id', '=', 'f.service_detail_import_id')
                ->where('i.service_id', $record->id)->where('i.source_table', 'LB')->where('f.status', 'ready')
                ->orderBy('f.id')->get(['f.id', 'f.name', 'f.preview_path', 'i.record_id'])->groupBy('record_id')
            : collect();
        $expected = \App\Modules\DataManagement\Support\HistoryValue::references($origin['activities_findings'] ?? null) ?? [];
        $linkedCodes = $activities?->pluck('code')->all() ?? [];
        $pendingActivities = $activities === null ? 0 : count(array_filter(
            $expected, fn ($id) => !in_array('NX-LB-'.$id, $linkedCodes, true)
        ));
        $originalAvailable = $activities !== null && \App\Modules\Services\UI\HistoricalReportEvidence::available($record);
        $originalActivities = $originalAvailable && $activities->isEmpty()
            ? \App\Modules\Services\UI\HistoricalReportEvidence::activities() : [];
        $originalDocument = $documents->first(fn ($document) => $document->kind === 'report_pdf' && $document->status === 'ready');
        $status = Fields::statuses()[$record->status] ?? $record->status;

        return response()->view('services::service-report', compact(
            'record', 'ticket', 'equipment', 'institution', 'activities', 'protocols', 'components',
            'componentFiles', 'recommendations', 'documents', 'status', 'origin', 'signatures', 'signatureFiles', 'parts', 'activityFiles', 'pendingActivities', 'originalAvailable', 'originalActivities', 'originalDocument'
        ))->header('Cache-Control', 'private, no-store');
    }
}
