<?php

namespace App\Modules\DataManagement\ServiceDetails;

use Illuminate\Support\Facades\{Crypt, DB};

class ImportServiceDetail
{
    public function execute(string $code, array $row, string $directory, int $actor, ?string $activityParent = null): array
    {
        $identity = ['source_table' => $code, 'source_id' => (string) $row['ninox_id']];
        $entity = DetailFields::ENTITIES[$code]; $normalized = app(DetailFields::class)->normalize($code, $row);
        if ($code === 'LB' && $normalized['parent'] === null) {
            $normalized['parent'] = $activityParent;
        }
        $hash = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
        $import = DB::table('service_detail_imports')->where($identity)->lockForUpdate()->first();
        if ($import && $import->source_hash !== $hash) { return $this->result('conflict', ['source_conflict']); }
        $service = $normalized['parent'] ? DB::table('ninox_service_imports')->where('ninox_table', 'K')
            ->where('ninox_id', $normalized['parent'])->first() : null;
        $metadataCreated = !$import;
        if (!$import) {
            $id = DB::table('service_detail_imports')->insertGetId($identity + ['entity' => $entity,
                'parent_source_id' => $normalized['parent'], 'source_hash' => $hash,
                'payload' => Crypt::encryptString(json_encode($row, JSON_THROW_ON_ERROR)), 'issues' => '[]',
                'created_at' => now(), 'updated_at' => now()]);
            $import = DB::table('service_detail_imports')->where('id', $id)->first();
        }
        if (!$service || !DB::table('services')->where('id', $service->service_id)->exists()) {
            DB::table('service_detail_imports')->where('id', $import->id)->update(['issues' => '["service_reference_pending"]', 'updated_at' => now()]);
            return $this->result('pending', ['service_reference_pending'], $metadataCreated);
        }
        $values = ['service_id' => $service->service_id] + $normalized['fields'];
        if ($code === 'LB') { $values['photos'] = []; }
        $existing = $import->record_id ? DB::table($entity)->where('id', $import->record_id)->lockForUpdate()->first() : null;
        if ($import->record_id && !$existing) { return $this->result('conflict', ['destination_missing']); }
        if ($existing && $import->applied_hash !== $this->fingerprint($existing, array_keys($values))) {
            return $this->result('conflict', ['local_edit_conflict']);
        }
        $issues = []; $photos = [];
        foreach (app(DetailFields::class)->fileFields($code, $row) as $kind => $references) {
            if (!is_array($references) || count($references) > 100) { $issues[] = 'file_reference_invalid'; continue; }
            foreach ($references as $reference) {
                if (!is_array($reference)) { $issues[] = 'file_reference_invalid'; continue; }
                $file = app(DetailAsset::class)->execute($import->id, $kind, $reference, $directory, $actor, (string) $row['ninox_id']);
                if ($file['issue']) { $issues[] = $file['issue']; }
                if ($file['preview']) { $photos[] = $file['preview']; }
            }
        }
        if ($code === 'LB') { $values['photos'] = array_slice(array_values(array_unique($photos)), 0, 4); }
        $stored = $values;
        if ($code === 'LB') { $stored['photos'] = json_encode($values['photos'], JSON_THROW_ON_ERROR); }
        $status = 'existing';
        if (!$existing) {
            $recordCode = 'NX-'.$code.'-'.$row['ninox_id'];
            if (DB::table($entity)->where('code', $recordCode)->exists()) { return $this->result('conflict', ['code_occupied'], $metadataCreated); }
            if ($code === 'LB') { $stored += ['created_by' => $actor, 'lock_version' => 1]; }
            $recordId = DB::table($entity)->insertGetId(['code' => $recordCode] + $stored + ['created_at' => now(), 'updated_at' => now()]);
            $status = 'created';
        } else {
            $recordId = $existing->id;
            if ($this->fingerprint($existing, array_keys($values)) !== hash('sha256', json_encode($values, JSON_THROW_ON_ERROR))) {
                DB::table($entity)->where('id', $recordId)->update($stored + ['updated_at' => now()]); $status = 'updated';
            }
        }
        $record = DB::table($entity)->where('id', $recordId)->first();
        DB::table('service_detail_imports')->where('id', $import->id)->update(['record_id' => $recordId,
            'service_id' => $service->service_id, 'parent_source_id' => $normalized['parent'], 'issues' => json_encode(array_values(array_unique($issues))),
            'applied_hash' => $this->fingerprint($record, array_keys($values)), 'updated_at' => now()]);
        return $this->result($status, $issues, $metadataCreated);
    }

    private function fingerprint(object $record, array $keys): string
    {
        $values = [];
        foreach ($keys as $key) { $values[$key] = $key === 'photos' ? (json_decode($record->$key ?? '[]', true) ?? []) : $record->$key; }
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    private function result(string $status, array $issues, bool $metadataCreated = false): array
    {
        return ['status' => $status, 'metadata_created' => $metadataCreated, 'issues' => array_map(fn ($code) => ['severity' => $status === 'conflict' ? 'error' : 'warning',
            'code' => $code, 'message' => match ($code) {
                'service_reference_pending' => 'Origen conservado; falta la bitácora padre o su referencia es ambigua.',
                'local_edit_conflict' => 'Se conservó una edición local. No se sobrescribieron los datos.',
                'source_conflict' => 'El origen cambió respecto de la importación anterior. Se conserva el destino para revisión.',
                'file_missing_or_invalid' => 'Un adjunto no existe o no coincide con su integridad/tipo.',
                'photo_preview_pending' => 'Original conservado; falta generar su vista previa.',
                default => 'Referencia o destino pendiente de revisión: '.$code,
            }], array_values(array_unique($issues)))];
    }
}
