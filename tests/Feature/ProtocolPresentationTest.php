<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\MaintenanceProtocols\Models\{MaintenanceProtocol, ProtocolStep};
use App\Modules\MaintenanceProtocols\Queries\ProtocolQuery;
use App\Modules\MaintenanceProtocols\UI\ProtocolPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class ProtocolPresentationTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void { parent::setUp(); $this->bootWorkflow(); Storage::fake('local'); }

    private function protocol(string $id = '100', string $name = 'Protocolo visible'): MaintenanceProtocol
    {
        return MaintenanceProtocol::create(['source_id' => $id, 'name' => $name, 'code' => 'COD-'.$id, 'version' => 'v1',
            'type' => 'Sistema', 'model_info' => 'Modelo original', 'description' => str_repeat('Descripción completa ', 400),
            'is_obsolete' => false, 'source_hash' => str_repeat('a', 64),
            'source_payload' => ['model_options' => ['Modelo A', 'Modelo B'], 'components' => [0, 123], 'company_id' => 1]]);
    }

    private function step(MaintenanceProtocol $protocol, string $id = '200'): ProtocolStep
    {
        return $protocol->steps()->create(['source_id' => $id, 'parent_source_id' => $protocol->source_id,
            'position' => 1, 'step_number' => 0, 'instruction' => str_repeat('Instrucción completa ', 400),
            'report_text' => 'TEXTO-UNICO-PARA-BUSQUEDA', 'range' => '0', 'type' => 'MEDICION',
            'include_in_report' => false, 'source_hash' => str_repeat('b', 64), 'source_payload' => []]);
    }

    public function test_text_actions_are_separate_from_fixed_width_navigation_controls(): void
    {
        $this->protocol(); $html = $this->get('/operations/maintenance-protocols')->assertOk()->getContent();
        $dom = new \DOMDocument; @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($dom);
        $actions = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' ops-context-actions ')]")->item(0);
        $navigation = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' ops-view-nav ')]")->item(0);
        $this->assertStringContainsString('Pasos por revisar', $actions->textContent);
        $this->assertStringNotContainsString('Pasos por revisar', $navigation->textContent);
        $this->assertStringContainsString('Todas las columnas', $actions->textContent);
        $this->assertStringContainsString('maintenance-protocols.css?v=11.69.0', $html);
    }

    public function test_sheet_renders_full_text_zero_values_arrays_and_files_safely(): void
    {
        $protocol = $this->protocol(); $step = $this->step($protocol);
        $file = $step->files()->create(['name' => 'Guía completa del procedimiento.png', 'sha256' => str_repeat('c', 64),
            'path' => 'maintenance-protocols/images/'.str_repeat('c', 64).'.png', 'mime' => 'image/png']);
        $this->get(route('operations.protocol-sheet', $protocol))->assertOk()
            ->assertSee($protocol->description)->assertSee($step->instruction)->assertSee('Paso 0')
            ->assertSee('Modelo A, Modelo B')->assertSee('0, 123')->assertSee('Guía completa del procedimiento.png')
            ->assertSee(route('operations.protocol-file', $file), false)->assertSee('Abrir imagen completa')
            ->assertSee('Instrucción interna')->assertSee('Expandir todos')->assertSee('Rango / valor de referencia');
        $protocol->update(['description' => '<script>alert("unsafe")</script>']);
        $this->get(route('operations.protocol-sheet', $protocol))->assertOk()
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert("unsafe")</script>', false);
    }

    public function test_drawer_displays_complete_read_only_values_and_link_to_full_sheet(): void
    {
        $protocol = $this->protocol(); $this->step($protocol);
        Livewire::test(ProtocolPage::class)->call('edit', $protocol->id)
            ->assertSee($protocol->description)->assertSee('Abrir ficha completa')->assertSee('Instrucción completa');
        $this->assertSame($protocol->description, $protocol->fresh()->description);
    }

    public function test_search_finds_protocol_by_step_text_and_counts_all_attachments(): void
    {
        $protocol = $this->protocol(); $step = $this->step($protocol); $this->protocol('101', 'Otro protocolo');
        $step->files()->create(['name' => 'Guía.pdf', 'sha256' => str_repeat('d', 64),
            'path' => 'maintenance-protocols/images/'.str_repeat('d', 64).'.pdf', 'mime' => 'application/pdf']);
        $rows = app(ProtocolQuery::class)->records('TEXTO-UNICO');
        $this->assertSame([$protocol->id], $rows->pluck('id')->all());
        $this->assertSame(1, $rows->first()->files_count);
        $empty = app(ProtocolQuery::class)->records('Otro protocolo')->first();
        $this->assertSame(0, $empty->steps_count); $this->assertSame(0, $empty->files_count);
    }

    public function test_pending_view_filters_steps_and_closes_the_drawer(): void
    {
        $protocol = $this->protocol(); $step = $this->step($protocol);
        $step->update(['maintenance_protocol_id' => null, 'instruction' => 'PENDIENTE-ENCONTRAR']);
        Livewire::test(ProtocolPage::class)->call('edit', $protocol->id)->call('togglePending')
            ->assertSet('formOpen', false)->assertSet('showPending', true)
            ->set('search', 'PENDIENTE-ENCONTRAR')->assertSee('Pasos pendientes de relación')->assertSee('PENDIENTE-ENCONTRAR')
            ->set('search', 'NO-EXISTE')->assertSee('No hay pasos pendientes que coincidan con la búsqueda.')
            ->assertDontSee('PENDIENTE-ENCONTRAR');
        $this->assertNull($step->fresh()->maintenance_protocol_id);
    }

    public function test_all_columns_include_state_model_and_attachment_count(): void
    {
        $this->protocol();
        Livewire::test(ProtocolPage::class)->call('showAllColumns')->assertSet('visibleColumns',
            ['name', 'code', 'version', 'type', 'model_info', 'status_label', 'steps_count', 'files_count']);
    }

    public function test_sheet_enforces_permissions_and_missing_records(): void
    {
        $protocol = $this->protocol();
        $this->get('/operations/maintenance-protocols/999999/ficha')->assertNotFound();
        $user = User::factory()->create(); $user->givePermissionTo('workflow.access');
        $this->actingAs($user)->get(route('operations.protocol-sheet', $protocol))->assertForbidden();
        auth()->logout();
        $this->get(route('operations.protocol-sheet', $protocol))->assertRedirect(route('login'));
    }
}
