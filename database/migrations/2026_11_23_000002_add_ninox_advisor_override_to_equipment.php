<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('equipment', fn (Blueprint $table) => $table->string('ninox_advisor_override', 20)->nullable());
    }

    public function down(): void
    {
        Schema::table('equipment', fn (Blueprint $table) => $table->dropColumn('ninox_advisor_override'));
    }
};
