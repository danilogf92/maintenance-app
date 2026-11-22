<?php

namespace App\Modules\DataManagement\Seed;

use Illuminate\Support\Facades\{Crypt, DB, Schema};

/** Insert-only store with stable keys. Existing records are never rewritten. */
class SeedRecords
{
    public array $counts = [];
    private array $new = [];
    private array $columns = [];

    public function __construct(public int $actor) {}

    public function keep(string $table, array $key, array $values): int
    {
        $this->counts[$table] ??= ['read' => 0, 'created' => 0, 'existing' => 0];
        $this->counts[$table]['read']++;
        $record = DB::table($table)->where($key)->lockForUpdate()->first();
        if ($record) { $this->counts[$table]['existing']++; return (int) $record->id; }
        $values = [...$values, ...$key, 'created_at' => now(), 'updated_at' => now()];
        foreach ($values as &$value) { if (is_array($value)) { $value = json_encode($value, JSON_THROW_ON_ERROR); } }
        unset($value);
        $id = DB::table($table)->insertGetId($values);
        $this->new[$table][$id] = true;
        $this->counts[$table]['created']++;
        return $id;
    }

    public function coded(string $table, string $suffix, array $values): int
    {
        $this->columns[$table] ??= Schema::getColumnListing($table);
        if (in_array('created_by', $this->columns[$table], true)) { $values['created_by'] = $this->actor; }
        if (in_array('lock_version', $this->columns[$table], true)) { $values['lock_version'] = 1; }
        return $this->keep($table, ['code' => 'SEED-'.$suffix], $values);
    }

    public function isNew(string $table, int $id): bool { return isset($this->new[$table][$id]); }

    public function encrypted(array $value): string
    {
        return Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR));
    }
}
