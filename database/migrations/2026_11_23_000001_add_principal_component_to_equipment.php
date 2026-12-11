<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('equipment', fn (Blueprint $table) => $table->foreignId('principal_component_id')
            ->nullable()->constrained('equipment_components')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('equipment', fn (Blueprint $table) => $table->dropConstrainedForeignId('principal_component_id'));
    }
};
