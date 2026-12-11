<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('sales_advisor_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('equipment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('serial', 100)->nullable();
            $table->string('source_id', 20)->nullable();
            $table->unique(['equipment_id', 'source_id']);
            $table->timestamps();
        });
        Schema::create('equipment_contact', function (Blueprint $table) {
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('source_id', 20)->nullable();
            $table->primary(['equipment_id', 'contact_id']);
            $table->unique(['equipment_id', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_contact');
        Schema::dropIfExists('equipment_components');
        Schema::table('equipment', fn (Blueprint $table) => $table->dropConstrainedForeignId('sales_advisor_id'));
    }
};
