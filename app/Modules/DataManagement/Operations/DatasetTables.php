<?php

namespace App\Modules\DataManagement\Operations;

use Illuminate\Support\Facades\Schema;

class DatasetTables
{
    public const PRESERVED = ['migrations', 'data_operations', 'data_import_runs', 'roles', 'permissions', 'role_has_permissions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens'];

    public function ordered(): array
    {
        $tables = array_values(array_diff(Schema::getTableListing(schemaQualified: false), self::PRESERVED)); sort($tables); $pending = array_fill_keys($tables, []);
        foreach ($tables as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                if (isset($pending[$key['foreign_table']]) && $key['foreign_table'] !== $table) { $pending[$table][] = $key['foreign_table']; }
            }
        }
        $result = [];
        while ($pending) {
            $ready = array_keys(array_filter($pending, fn ($parents) => !array_intersect($parents, array_keys($pending))));
            if (!$ready) { throw new \RuntimeException('Hay un ciclo de relaciones que necesita un plan explícito de borrado.'); }
            foreach ($ready as $table) { $result[] = $table; unset($pending[$table]); }
        }
        return $result;
    }

    public function fingerprint(): string
    {
        $schema = [];
        foreach ($this->ordered() as $table) {
            $schema[$table] = ['columns' => array_map(fn ($column) => array_intersect_key($column, array_flip(['name', 'type_name', 'nullable', 'default'])), Schema::getColumns($table)),
                'relations' => array_map(fn ($key) => array_intersect_key($key, array_flip(['columns', 'foreign_table', 'foreign_columns', 'on_delete'])), Schema::getForeignKeys($table))];
        }
        return hash('sha256', json_encode($schema, JSON_THROW_ON_ERROR));
    }

    public function authorizationFingerprint(): string
    {
        $rows = [];
        foreach (['roles', 'permissions', 'role_has_permissions'] as $table) {
            $columns = $table === 'role_has_permissions' ? ['role_id', 'permission_id'] : ['id', 'name', 'guard_name'];
            $rows[$table] = \Illuminate\Support\Facades\DB::table($table)->select($columns)->orderBy($columns[0])
                ->when($table === 'role_has_permissions', fn ($query) => $query->orderBy('permission_id'))->get()->map(fn ($row) => (array) $row)->all();
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }
}
