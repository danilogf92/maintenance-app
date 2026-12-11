<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Equipment\Import\ImportEquipment;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Equipment\UI\{EquipmentPage, EquipmentRelations};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class EquipmentRelationsTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    public function test_received_equipment_can_keep_confirmed_relations_and_original_maintenance_values(): void
    {
        $this->bootWorkflow();
        app(ImportEquipment::class)->execute([
            'ninox_table' => 'C', 'ninox_id' => '493', 'main_component' => 'APOLLO',
            'equipment_components' => [3677], 'conctacts_users' => [223], 'sales_advisor' => 21,
            'date_last_maintenance' => '2026-10-14', 'value_25' => 0, 'documentation_ok' => false,
        ]);
        $equipment = Equipment::where('code', 'EQ-REC-493')->firstOrFail();
        $contact = Contact::create(['code' => 'TEST-493', 'name' => 'Contacto del equipo', 'active' => true]);

        Livewire::test(EquipmentPage::class)->call('edit', $equipment->id)
            ->assertSee('Último mantenimiento registrado')->assertSee('2026-10-14')
            ->assertSee('Frecuencia manual (días, original)');
        Livewire::test(EquipmentRelations::class, ['equipmentId' => $equipment->id])
            ->set('componentName', 'Brazo derecho')->set('componentSource', '3677')->call('addComponent')
            ->assertHasNoErrors()->assertSee('Brazo derecho')
            ->set('componentName', 'Componente repetido')->set('componentSource', '3677')->call('addComponent')
            ->assertHasErrors('componentSource')
            ->set('contactId', (string) $contact->id)->set('contactSource', '223')->call('linkContact')
            ->assertHasNoErrors()
            ->set('advisorId', (string) $this->admin->id)->call('assignAdvisor')->assertHasNoErrors();

        $this->assertDatabaseCount('equipment_components', 1);
        $this->assertDatabaseHas('equipment_contact', ['equipment_id' => $equipment->id, 'contact_id' => $contact->id, 'source_id' => '223']);
        $this->assertSame($this->admin->id, $equipment->fresh()->sales_advisor_id);
        $this->assertSame(21, $equipment->receivedSource->payload['sales_advisor']);

        $viewer = User::factory()->create();
        $viewer->assignRole('CEO');
        Livewire::actingAs($viewer)->test(EquipmentRelations::class, ['equipmentId' => $equipment->id])
            ->call('assignAdvisor')->assertForbidden();
    }
}
