<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('operation', 30);
            $table->string('status', 40)->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('protected_user_id');
            $table->string('version', 40);
            $table->string('step')->nullable();
            $table->json('summary');
            $table->json('issues');
            $table->json('context');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
        Schema::table('data_import_runs', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable();
            $table->json('context')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_import_runs', fn (Blueprint $table) => $table->dropColumn(['started_at', 'context']));
        Schema::dropIfExists('data_operations');
    }
};
