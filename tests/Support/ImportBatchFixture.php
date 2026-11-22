<?php

namespace Tests\Support;

use App\Modules\DataManagement\Jobs\{RunDataOperation, ProcessImportBatch};
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\StartOperation;
use Illuminate\Support\Facades\{Queue, Storage};

trait ImportBatchFixture
{
    protected function bootBatchImport(): void
    {
        $this->bootWorkflow(); Storage::fake('local'); Storage::fake('public'); Storage::fake('source');
        config(['data-management.protected_admin_path' => Storage::disk('local')->path('data-management/protected.json'),
            'data-management.source_root' => Storage::disk('source')->path(''),
            'data-management.mapping_path' => Storage::disk('local')->path('mapping.json')]);
        copy(base_path('data/correspondencias.json.example'), config('data-management.mapping_path'));
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save($this->admin->id);
        Queue::fake();
    }

    protected function putSource(string $code, array $rows): void
    {
        Storage::disk('source')->put($code.'/DataSanitized/records.jsonl', implode("\n", array_map(fn ($row) => json_encode($row), $rows))."\n");
    }

    protected function beginImport(): DataOperation
    {
        $this->actingAs($this->admin->fresh());
        $run = app(StartOperation::class)->execute('import');
        app()->call([new RunDataOperation($run->id), 'handle']);
        return $run->fresh();
    }

    protected function drainImport(DataOperation $run): DataOperation
    {
        for ($i = 0; $i < 300 && !$run->fresh()->finished_at; $i++) {
            $fresh = $run->fresh();
            app()->call([new ProcessImportBatch($run->id, $fresh->context['batch']['sequence']), 'handle']);
        }
        $this->actingAs($this->admin->fresh());
        $this->assertNotNull($run->fresh()->finished_at, 'El importador no terminó dentro del límite de lotes de la prueba.');
        return $run->fresh();
    }
}
