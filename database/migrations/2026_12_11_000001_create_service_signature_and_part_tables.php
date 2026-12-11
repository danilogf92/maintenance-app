<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            'service_signatures' => ['name', 'title', 'position', 'client_comment'],
            'service_parts' => ['description', 'globan', 'quantity', 'local_part_number', 'lot_serial_number'],
        ] as $table => $fields) {
            Schema::create($table, function (Blueprint $t) use ($fields) {
                $t->id();
                $t->foreignId('service_id')->constrained()->cascadeOnDelete();
                $t->string('code', 64)->unique();
                foreach ($fields as $field) {
                    $t->text($field)->nullable();
                }
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_parts');
        Schema::dropIfExists('service_signatures');
    }
};
