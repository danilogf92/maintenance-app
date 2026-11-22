<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_equipment_sources', function (Blueprint $table) {
            $table->id();
            $table->string('source_id', 40)->unique();
            $table->string('source_hash', 64);
            $table->foreignId('maintenance_contract_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->longText('payload');
            $table->json('issues')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_equipment_sources');
    }
};
