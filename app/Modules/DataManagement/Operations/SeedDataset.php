<?php

namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Seed\{SeedOrganizations, SeedRecords, SeedWorkflow};
use Illuminate\Support\Facades\{DB, Schema};

class SeedDataset
{
    public function execute(DataOperation $run): void
    {
        $owner = User::findOrFail($run->protected_user_id);
        if (!$owner->is_active || !$owner->hasRole('SuperAdmin')) {
            throw new OperationException('protected_account_invalid', 'La cuenta protegida debe ser SuperAdmin activo.');
        }
        $context = $run->context;
        $context['seed_mode'] = 'direct';
        $context['source'] = 'Datos de ejemplo locales · códigos SEED-';
        $context['scope'] = 'Módulos operativos desarrollados; no se simulan importaciones, documentos ni firmas.';
        $run->update(['context' => $context, 'step' => 'Creando datos de ejemplo directamente en la base']);
        DB::transaction(function () use ($run, $context) {
            $tables = array_values(array_diff(Schema::getTableListing(schemaQualified: false), [
                'migrations', 'data_operations', 'data_import_runs', 'sessions', 'password_reset_tokens',
                'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
            ]));
            $before = [];
            foreach ($tables as $table) { $before[$table] = DB::table($table)->count(); }
            $store = new SeedRecords($run->requested_by);
            $organization = app(SeedOrganizations::class)->execute($store);
            app(SeedWorkflow::class)->execute($store, $organization);
            $summary = $store->counts;
            foreach ($tables as $table) {
                $created = DB::table($table)->count() - $before[$table];
                if ($created > 0 || isset($summary[$table])) {
                    $summary[$table] = ['read' => $created + ($store->counts[$table]['existing'] ?? 0),
                        'created' => $created, 'existing' => $store->counts[$table]['existing'] ?? 0];
                }
            }
            // Commit the business data and its result together.
            $run->update(['summary' => $summary, 'context' => $context, 'step' => 'Datos de ejemplo creados']);
        });
    }
}
