<?php

namespace Tests\Feature;

use App\Modules\Services\Models\NinoxServiceImport;
use App\Modules\Services\UI\ServiceDetailsPanel;
use App\Modules\TechnicalReports\Queries\ReportData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Livewire\Livewire;
use Tests\Support\{WorkflowFixture, ImportBatchFixture};
use Tests\TestCase;

class ServiceDetailImportTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture, ImportBatchFixture;

    protected function setUp(): void { parent::setUp(); $this->bootBatchImport(); }

    private function parentService(): array
    {
        $fixture = $this->workflow();
        NinoxServiceImport::create(['service_id' => $fixture['service']->id, 'ninox_table' => 'K', 'ninox_id' => '10',
            'source_hash' => hash('sha256', 'parent'), 'payload' => ['ninox_table' => 'K', 'ninox_id' => '10']]);
        return $fixture;
    }

    private function details(): void
    {
        $this->putSource('LB', [['ninox_table' => 'LB', 'ninox_id' => '1', 'report_id' => 10,
            'description' => 'Actividad original', 'issue_description' => 'Hallazgo original', 'activity_photo' => [], 'issue_photo' => []]]);
        $this->putSource('OE', [['ninox_table' => 'OE', 'ninox_id' => '2', 'service_report' => 10,
            'component_type' => 'Sensor', 'description' => 'Componente original', 'serial_number' => 'SERIE-1', 'quantity' => 2, 'image' => []]]);
        $this->putSource('WB', [['ninox_table' => 'WB', 'ninox_id' => '3', 'value_1' => 'Recomendación original', 'value_2' => [10], 'value_3' => 'Autor original']]);
    }

    public function test_all_three_sources_link_to_the_exact_service_and_appear_in_report_data(): void
    {
        $fixture = $this->parentService(); $this->details(); $run = $this->drainImport($this->beginImport());
        $this->assertSame(1, $run->summary['activities']['created']);
        $this->assertSame(1, $run->summary['service_components']['created']);
        $this->assertSame(1, $run->summary['service_recommendations']['created']);
        $this->assertDatabaseHas('activities', ['code' => 'NX-LB-1', 'service_id' => $fixture['service']->id, 'result' => 'Hallazgo original']);
        $this->assertDatabaseHas('service_components', ['code' => 'NX-OE-2', 'service_id' => $fixture['service']->id]);
        $data = app(ReportData::class)->execute($fixture['service'], 'TEST', 'Informe de prueba');
        $this->assertStringContainsString('Componente original', $data['components'][0]['description']);
        $this->assertStringContainsString('Recomendación original', implode(' ', $data['recommendations']));
        $this->assertStringContainsString('Hallazgo original', implode(' ', array_column($data['activities'], 'result')));
        Livewire::test(ServiceDetailsPanel::class, ['serviceId' => $fixture['service']->id])
            ->assertSee('Componente original')->assertSee('Autor original');
        $payload = DB::table('service_detail_imports')->where('source_table', 'WB')->value('payload');
        $this->assertStringNotContainsString('Recomendación original', $payload);
    }

    public function test_activities_only_import_links_to_the_existing_report(): void
    {
        $fixture = $this->parentService();
        $this->details();
        $run = app(\App\Modules\DataManagement\Operations\StartOperation::class)->execute('import', activitiesOnly: true);
        app()->call([new \App\Modules\DataManagement\Jobs\RunDataOperation($run->id), 'handle']);
        $finished = $this->drainImport($run);

        $this->assertSame(1, $finished->summary['activities']['created']);
        $this->assertDatabaseHas('activities', ['code' => 'NX-LB-1', 'service_id' => $fixture['service']->id]);
        $this->assertDatabaseCount('service_components', 0);
        $this->assertDatabaseCount('service_recommendations', 0);
    }

    public function test_repeating_import_has_no_duplicates_and_preserves_local_edits(): void
    {
        $this->parentService(); $this->details(); $this->drainImport($this->beginImport());
        $repeat = $this->drainImport($this->beginImport());
        $this->assertSame(1, $repeat->summary['activities']['existing']);
        $this->assertDatabaseCount('service_components', 1); $this->assertDatabaseCount('service_recommendations', 1);
        DB::table('activities')->where('code', 'NX-LB-1')->update(['result' => 'Edición local']);
        $edited = $this->drainImport($this->beginImport());
        $this->assertSame(1, $edited->summary['activities']['conflict']);
        $this->assertDatabaseHas('activities', ['code' => 'NX-LB-1', 'result' => 'Edición local']);
        $this->assertContains('local_edit_conflict', array_column($edited->issues, 'code'));
    }

    public function test_missing_parent_is_preserved_as_pending_and_can_be_resolved_later(): void
    {
        $this->details(); $first = $this->drainImport($this->beginImport());
        $this->assertSame(1, $first->summary['activities']['pending']);
        $this->assertDatabaseCount('activities', 0); $this->assertDatabaseCount('service_detail_imports', 3);
        $fixture = $this->parentService(); $second = $this->drainImport($this->beginImport());
        $this->assertSame(1, $second->summary['activities']['created']);
        $this->assertDatabaseHas('service_detail_imports', ['source_table' => 'LB', 'service_id' => $fixture['service']->id]);
    }

    public function test_ambiguous_parent_is_not_guessed(): void
    {
        $this->parentService();
        $this->putSource('WB', [['ninox_table' => 'WB', 'ninox_id' => '3', 'value_1' => 'Texto', 'value_2' => [10,11], 'value_3' => 'Autor']]);
        $run = $this->drainImport($this->beginImport());
        $this->assertSame(1, $run->summary['service_recommendations']['pending']);
        $this->assertDatabaseCount('service_recommendations', 0);
    }

    public function test_changed_source_is_a_conflict_instead_of_overwriting(): void
    {
        $this->parentService(); $this->details(); $this->drainImport($this->beginImport());
        $this->putSource('WB', [['ninox_table' => 'WB', 'ninox_id' => '3', 'value_1' => 'Texto cambiado', 'value_2' => [10], 'value_3' => 'Autor original']]);
        $run = $this->drainImport($this->beginImport());
        $this->assertSame(1, $run->summary['service_recommendations']['conflict']);
        $this->assertDatabaseHas('service_recommendations', ['text' => 'Recomendación original']);
    }

    public function test_verified_original_photo_is_private_and_has_a_report_preview(): void
    {
        $fixture = $this->parentService();
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAIAAAD8GO2jAAAAKUlEQVR4nO3NMQEAAAjDsIFypGMCvlRAU8nks369AwAAAAAAAAAAgMMWnwkAwH+RaUUAAAAASUVORK5CYII=');
        $path = 'files/activity_photo/1/image.png';
        Storage::disk('source')->put('LB/DataSanitized/'.$path, $bytes);
        $this->putSource('LB', [['ninox_table' => 'LB', 'ninox_id' => '1', 'report_id' => 10,
            'description' => 'Actividad', 'issue_description' => 'Hallazgo', 'activity_photo' => [[
                'name' => 'image.png', 'path' => $path, 'sha256' => hash('sha256', $bytes)]], 'issue_photo' => []]]);
        $run = $this->drainImport($this->beginImport());
        $file = DB::table('service_detail_files')->first();
        $this->assertSame('ready', $file->status, json_encode($run->issues));
        $this->assertNotNull($file->preview_path, json_encode($run->issues));
        Storage::disk('local')->assertExists($file->path); Storage::disk('local')->assertExists($file->preview_path);
        $this->assertSame($bytes, Storage::disk('local')->get($file->path));
        $this->get(route('services.detail-file', ['service' => $fixture['service']->id, 'file' => $file->id]))->assertOk();
        $other = \App\Models\User::factory()->create(); $other->assignRole('Técnico'); $this->actingAs($other);
        $this->get(route('services.detail-file', ['service' => $fixture['service']->id, 'file' => $file->id]))->assertNotFound();
    }

    public function test_missing_photo_is_reported_without_discarding_the_activity(): void
    {
        $this->parentService();
        $this->putSource('LB', [['ninox_table' => 'LB', 'ninox_id' => '1', 'report_id' => 10, 'description' => 'Actividad',
            'activity_photo' => [['name' => 'missing.png', 'path' => 'files/activity_photo/1/missing.png', 'sha256' => str_repeat('a',64)]]]]);
        $run = $this->drainImport($this->beginImport());
        $this->assertDatabaseHas('activities', ['code' => 'NX-LB-1']);
        $this->assertDatabaseHas('service_detail_files', ['status' => 'missing']);
        $this->assertContains('file_missing_or_invalid', array_column($run->issues, 'code'));
    }
    public function test_invalid_photo_integrity_does_not_discard_text_or_expose_a_file(): void
    {
        $this->parentService(); $path = 'files/image/2/bad.jpg';
        Storage::disk('source')->put('OE/DataSanitized/'.$path, 'not the expected content');
        $this->putSource('OE', [['ninox_table'=>'OE','ninox_id'=>'2','service_report'=>10,'description'=>'Texto conservado',
            'image'=>[['name'=>'bad.jpg','path'=>$path,'sha256'=>str_repeat('a',64)]]]]);
        $run = $this->drainImport($this->beginImport());
        $this->assertDatabaseHas('service_components', ['description'=>'Texto conservado']);
        $this->assertDatabaseHas('service_detail_files', ['status'=>'invalid', 'path'=>null]);
        $this->assertContains('file_missing_or_invalid', array_column($run->issues, 'code'));
    }

    public function test_path_traversal_reference_is_rejected_without_reading_an_external_file(): void
    {
        $this->parentService();
        $this->putSource('LB', [['ninox_table'=>'LB','ninox_id'=>'1','report_id'=>10,'description'=>'Actividad',
            'activity_photo'=>[['path'=>'../../outside.txt','sha256'=>str_repeat('a',64),'name'=>'outside.txt']]]]);
        $run = $this->drainImport($this->beginImport());
        $this->assertDatabaseHas('activities', ['code'=>'NX-LB-1']);
        $this->assertDatabaseCount('service_detail_files', 0);
        $this->assertContains('file_reference_invalid', array_column($run->issues, 'code'));
    }

    public function test_photo_from_another_source_record_is_not_attached_even_inside_the_same_folder(): void
    {
        $this->parentService();
        $path = 'files/activity_photo/999/other.png'; Storage::disk('source')->put('LB/DataSanitized/'.$path, 'other record');
        $this->putSource('LB', [['ninox_table'=>'LB','ninox_id'=>'1','report_id'=>10,'description'=>'Actividad',
            'activity_photo'=>[['path'=>$path,'sha256'=>hash('sha256','other record'),'name'=>'other.png']]]]);
        $run = $this->drainImport($this->beginImport());
        $this->assertDatabaseHas('activities', ['code'=>'NX-LB-1']); $this->assertDatabaseCount('service_detail_files', 0);
        $this->assertContains('file_reference_invalid', array_column($run->issues, 'code'));
    }

}
