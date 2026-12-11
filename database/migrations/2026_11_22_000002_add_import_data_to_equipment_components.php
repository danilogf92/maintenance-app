<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('equipment_components', function (Blueprint $table) {
            $table->longText('import_payload')->nullable();
            $table->json('import_photos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipment_components', fn (Blueprint $table) => $table->dropColumn(['import_payload', 'import_photos']));
    }
};
