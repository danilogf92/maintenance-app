<?php
namespace App\Modules\MaintenanceProtocols\Queries;
use App\Modules\MaintenanceProtocols\Configuration\Permissions;
use App\Modules\MaintenanceProtocols\Models\{MaintenanceProtocol, ProtocolStep};
class ProtocolQuery
{
    public function records(string $search)
    {
        Permissions::authorize();
        return MaintenanceProtocol::query()->withCount(['steps', 'files'])
            ->when($search !== '', fn ($q) => $q->where(fn ($m) => $m->where('name', 'like', '%'.$search.'%')
                ->orWhere('code', 'like', '%'.$search.'%')->orWhere('model_info', 'like', '%'.$search.'%')
                ->orWhere('version', 'like', '%'.$search.'%')->orWhere('type', 'like', '%'.$search.'%')
                ->orWhere('description', 'like', '%'.$search.'%')->orWhereHas('steps', fn ($steps) => $steps
                    ->where('instruction', 'like', '%'.$search.'%')->orWhere('report_text', 'like', '%'.$search.'%'))))
            ->orderBy('name')->orderBy('id')->get()->each(fn ($p) => $p->setAttribute('status_label',
                $p->is_obsolete === null ? 'Por verificar' : ($p->is_obsolete ? 'Obsoleto' : 'Vigente')));
    }
    public function details(?int $id): ?MaintenanceProtocol
    {
        Permissions::authorize(); return $id ? MaintenanceProtocol::with('steps.files')->findOrFail($id) : null;
    }
    public function pending(string $search = '')
    {
        Permissions::authorize(); return ProtocolStep::with('files')->whereNull('maintenance_protocol_id')
            ->when($search !== '', fn ($q) => $q->where(fn ($m) => $m->where('instruction', 'like', '%'.$search.'%')
                ->orWhere('report_text', 'like', '%'.$search.'%')->orWhere('source_id', 'like', '%'.$search.'%')
                ->orWhere('parent_source_id', 'like', '%'.$search.'%')->orWhere('type', 'like', '%'.$search.'%')))
            ->orderBy('parent_source_id')->orderBy('step_number')->orderBy('id')->get();
    }
}
