<?php

namespace App\Modules\Services\UI;

use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class RelatedActivities extends RelatedServiceRecords
{
    use WithPagination;

    public function updatedSearch(): void
    {
        $this->resetPage('activityPage');
    }

    public string $importNotice = '';

    public function importActivities(): void
    {
        app(\App\Modules\DataManagement\Operations\OperationAccess::class)->authorize();
        $service = VisibleRecords::query('services')->findOrFail($this->serviceId);
        abort_unless($service->ninoxImport()->where('ninox_table', 'K')->exists(), 404);
        app(\App\Modules\DataManagement\Operations\StartOperation::class)->execute(
            'import', activitiesOnly: true, activityServiceId: $service->id
        );
        $this->importNotice = 'Carga en cola. Actualiza la tabla al terminar la operación en Gestión de datos.';
    }

    public function render()
    {
        $service = VisibleRecords::query('services')->with('ninoxImport:id,service_id,ninox_table,ninox_id,payload')->findOrFail($this->serviceId);
        $search = trim($this->search);
        $items = VisibleRecords::query('activities')->where('service_id', $service->id)
            ->when($search !== '', fn ($query) => $query->where(function ($match) use ($search) {
                $pattern = '%'.$search.'%';
                $match->where('code', 'like', $pattern)
                    ->orWhere('description', 'like', $pattern)
                    ->orWhere('result', 'like', $pattern);
            }))
            ->latest('created_at')->orderBy('id')->paginate(20, $this->fields(), 'activityPage');

        $references = \App\Modules\DataManagement\Support\HistoryValue::references(
            $service->ninoxImport?->payload['activities_findings'] ?? null
        ) ?? [];
        $linked = $references ? DB::table('service_detail_imports as detail')
            ->join('activities as activity', 'activity.id', '=', 'detail.record_id')
            ->where('detail.service_id', $service->id)->where('activity.service_id', $service->id)
            ->where('detail.source_table', 'LB')->pluck('detail.source_id')->all() : [];
        $pending = array_diff($references, $linked);

        $meta = DB::table('service_detail_imports')->where('service_id', $service->id)
            ->where('source_table', 'LB')->whereIn('record_id', $items->pluck('id'))
            ->get(['id', 'record_id', 'source_id', 'payload'])->keyBy('record_id');
        $originalActivities = $items->total() === 0 && $search === '' && HistoricalReportEvidence::available($service)
            ? HistoricalReportEvidence::activities() : [];

        $staged = $pending ? DB::table('service_detail_imports')->where('source_table', 'LB')
            ->whereIn('source_id', $pending)->where('parent_source_id', $service->ninoxImport?->ninox_id)
            ->where(fn ($query) => $query->whereNull('service_id')->orWhere('service_id', $service->id))
            ->get(['id', 'source_id', 'service_id', 'payload'])->keyBy('source_id') : collect();

        $files = DB::table('service_detail_files')->whereIn('service_detail_import_id', $meta->pluck('id')->concat($staged->where('service_id', $service->id)->pluck('id')))
            ->where('status', 'ready')->whereIn('kind', ['activity_photo', 'issue_photo'])
            ->orderBy('id')->get(['id', 'service_detail_import_id', 'kind', 'name'])
            ->groupBy('service_detail_import_id');
        $source = $meta->map(fn ($detail) => [
            'id' => $detail->source_id,
            'fields' => json_decode(\Illuminate\Support\Facades\Crypt::decryptString($detail->payload), true, 64, JSON_THROW_ON_ERROR),
            'files' => $files->get($detail->id, collect())->groupBy('kind'),
        ]);

        $pendingRows = collect($pending)->map(function ($id) use ($staged, $files) {
            $detail = $staged->get($id);
            $fields = $detail
                ? json_decode(\Illuminate\Support\Facades\Crypt::decryptString($detail->payload), true, 64, JSON_THROW_ON_ERROR)
                : [];
            return [
                'id' => $id,
                'description' => $fields['description'] ?? $fields['value_1'] ?? null,
                'result' => $fields['result'] ?? null,
                'finding' => $fields['issue_description'] ?? $fields['value_3'] ?? null,
                'step' => $fields['step'] ?? null,
                'type' => $fields['type'] ?? null,
                'files' => $detail ? $files->get($detail->id, collect())->groupBy('kind') : collect(),
            ];
        })->filter(fn ($row) => $search === '' || collect([
            $row['id'], $row['description'], $row['result'], $row['finding'],
        ])->contains(fn ($value) => is_scalar($value) && mb_stripos((string) $value, $search) !== false));

        return view($this->viewName(), [
            'source' => $source,
            'originalActivities' => $originalActivities,
            'pendingRows' => $pendingRows,
            'canImport' => $pending && auth()->user()->hasRole('SuperAdmin')
                && \App\Modules\DataManagement\Configuration\Permissions::allows('manage'),
            'items' => $items,
            'pending' => $pending,
            'canCreate' => Permissions::allows('activities', 'manage'),
        ]);
    }

    protected function module(): string { return 'activities'; }
    protected function fields(): array { return ['id', 'code', 'service_id', 'description', 'result', 'photos', 'protocol_snapshot', 'created_at']; }
    protected function searchField(): string { return 'description'; }
    protected function viewName(): string { return 'services::Relations.activities'; }
}
