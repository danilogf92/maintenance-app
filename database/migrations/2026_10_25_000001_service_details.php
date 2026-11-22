<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_components', function (Blueprint $t) {
            $t->id(); $t->string('code', 40)->unique(); $t->foreignId('service_id')->constrained()->restrictOnDelete();
            foreach (['component_type','description','serial_number','fixed_asset_id','part_number','local_part_number',
                'importation_description','sap','state','principal_item','quantity'] as $field) { $t->text($field)->nullable(); }
            $t->timestamps();
        });
        Schema::create('service_recommendations', function (Blueprint $t) {
            $t->id(); $t->string('code', 40)->unique(); $t->foreignId('service_id')->constrained()->restrictOnDelete();
            $t->text('text')->nullable(); $t->text('author')->nullable(); $t->timestamps();
        });
        Schema::create('service_detail_imports', function (Blueprint $t) {
            $t->id(); $t->string('source_table', 8); $t->string('source_id', 40); $t->string('entity', 40);
            $t->unsignedBigInteger('record_id')->nullable(); $t->string('parent_source_id', 40)->nullable();
            $t->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
            $t->char('source_hash', 64); $t->char('applied_hash', 64)->nullable(); $t->longText('payload');
            $t->json('issues'); $t->timestamps(); $t->unique(['source_table','source_id']);
        });
        Schema::create('service_detail_files', function (Blueprint $t) {
            $t->id(); $t->foreignId('service_detail_import_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 40); $t->string('name'); $t->char('sha256', 64); $t->string('path')->nullable();
            $t->string('preview_path')->nullable(); $t->string('mime', 80)->nullable(); $t->string('status', 30);
            $t->unsignedBigInteger('bytes')->nullable(); $t->timestamps();
            $t->unique(['service_detail_import_id','kind','sha256'], 'service_detail_file_identity');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('service_detail_files'); Schema::dropIfExists('service_detail_imports');
        Schema::dropIfExists('service_recommendations'); Schema::dropIfExists('service_components');
    }
};
