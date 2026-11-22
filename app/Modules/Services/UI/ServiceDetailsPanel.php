<?php

namespace App\Modules\Services\UI;

use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ServiceDetailsPanel extends Component
{
    #[Locked] public int $serviceId;

    public function mount(int $serviceId): void { $this->serviceId = $serviceId; }

    public function render()
    {
        Permissions::authorize('services'); VisibleRecords::query('services')->findOrFail($this->serviceId);
        $components = DB::table('service_components')->where('service_id', $this->serviceId)->orderBy('id')->get();
        $recommendations = DB::table('service_recommendations')->where('service_id', $this->serviceId)->orderBy('id')->get();
        $files = DB::table('service_detail_files as files')->join('service_detail_imports as imports', 'imports.id', '=', 'files.service_detail_import_id')
            ->where('imports.service_id', $this->serviceId)->select('files.id','files.name','files.kind','files.status','imports.source_table')
            ->when(!Permissions::allows('activities'), fn ($q) => $q->where('imports.source_table', '!=', 'LB'))->get();
        return view('services::source-details', compact('components', 'recommendations', 'files'));
    }
}
