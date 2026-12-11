<?php

namespace App\Modules\Equipment\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentComponent extends Model
{
    protected $hidden = ['import_payload', 'import_photos'];

    protected function casts(): array
    {
        return ['import_payload' => 'encrypted:array', 'import_photos' => 'array'];
    }

    public const TABLE_COLUMNS = [
        'N.º Ninox', 'N.º de parte', 'Tipo de componente', 'Descripción de fábrica',
        'Serie / lote / rev.', 'Estado', 'Fotos',
    ];

    public function tableValues(): array
    {
        $source = $this->import_payload ?? [];

        return [
            $this->source_id,
            ($source['global_part_number'] ?? null) ?: ($source['value_5'] ?? null),
            ($source['component_type'] ?? null) ?: $this->name,
            $source['component_description_factory'] ?? null,
            ($source['serial_number'] ?? null) ?: $this->serial,
            $source['component_status'] ?? null,
            implode("\n", array_column($this->import_photos ?? [], 'name')),
        ];
    }

    protected $fillable = ['name', 'serial', 'source_id'];
}
