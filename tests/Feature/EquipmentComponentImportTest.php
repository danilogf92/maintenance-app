<?php

namespace Tests\Feature;

use App\Modules\DataManagement\Operations\ImportRows;
use App\Modules\Equipment\Import\ImportEquipment;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Equipment\UI\EquipmentPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class EquipmentComponentImportTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    public function test_import_links_photos_without_duplicating_or_changing_manual_component_data(): void
    {
        $this->bootWorkflow();
        $disk = Storage::fake('local');
        foreach (['427', '428'] as $id) {
            app(ImportEquipment::class)->execute(['ninox_table' => 'C', 'ninox_id' => $id, 'main_component' => 'Equipo '.$id]);
        }
        $equipment = Equipment::where('code', 'EQ-REC-427')->firstOrFail();
        $other = Equipment::where('code', 'EQ-REC-428')->firstOrFail();
        $component = $equipment->components()->create(['source_id' => '3523', 'name' => 'Nombre local']);
        $other->components()->create(['source_id' => '3524', 'name' => 'Asignación local']);
        $photo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWuoAAAAASUVORK5CYII=');
        $hash = hash('sha256', $photo);
        $path = 'files/component_image/3523/photo.png';
        $row = ['ninox_table' => 'Q', 'ninox_id' => '3523', 'related_equipment' => 427, 'component_type' => 'Tipo original',
            'component_image' => [['path' => $path, 'sha256' => $hash]], 'notes_related_to_component' => 'Nota original'];
        $group = ['entity' => 'equipment_components', 'directory' => $disk->path('export'), 'rows' => [
            $row,
            ['ninox_table' => 'Q', 'ninox_id' => '3524', 'related_equipment' => 427],
            ['ninox_table' => 'Q', 'ninox_id' => '3525', 'related_equipment' => 999],
        ]];

        $first = app(ImportRows::class)->execute('Q', $group, [], $this->admin->id);
        $this->assertSame(1, $first['counts']['updated']);
        $this->assertSame(1, $first['counts']['conflict']);
        $this->assertSame(1, $first['counts']['pending']);
        $this->assertContains('file_missing_or_invalid', array_column($first['issues'], 'code'));
        $disk->put('export/'.$path, $photo);

        $second = app(ImportRows::class)->execute('Q', $group, [], $this->admin->id);
        $this->assertSame(1, $second['counts']['updated']);
        $third = app(ImportRows::class)->execute('Q', $group, [], $this->admin->id);
        $this->assertSame(1, $third['counts']['existing']);
        $this->assertDatabaseCount('equipment_components', 2);
        $this->assertSame('Nombre local', $component->fresh()->name);
        $this->assertSame($row, $component->fresh()->import_payload);
        $disk->assertExists('equipment-component-photos/3523/'.$hash);

        Livewire::test(EquipmentPage::class)->call('edit', $equipment->id)
            ->assertSee('Nombre local')->assertSee('Nota original');
        $url = route('equipment.component-photo', [$component, $hash]);
        $this->actingAs($this->admin)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }
}
