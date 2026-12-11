<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ReportTemplates\Models\ReportTemplate;
use App\Modules\Workflow\UI\ServiceDesk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class ServiceDeskTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootWorkflow();
    }

    public function test_start_and_close_from_the_queue_require_a_saved_report(): void
    {
        ['ticket' => $ticket, 'service' => $service] = $this->workflow();
        $service->update(['status' => 'draft']);

        $desk = Livewire::test(ServiceDesk::class)
            ->call('selectTicket', $ticket->id)
            ->call('startService', $service->id)
            ->assertHasNoErrors()
            ->call('closeTicket', $service->id)
            ->assertHasErrors('closure');

        $this->assertSame('in_progress', $ticket->fresh()->status);
        $this->assertSame('in_progress', $service->fresh()->status);

        $report = $this->saveWorkflow('technical_reports', [
            'service_id' => $service->id,
            'report_template_id' => ReportTemplate::firstOrFail()->id,
            'title' => 'Informe del servicio',
        ]);
        $desk->call('selectTicket', $ticket->id)->call('closeTicket', $service->id)->assertHasNoErrors();

        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertSame('completed', $service->fresh()->status);
        $this->assertSame(1, (int) $report->fresh()->revision);
        $desk->set('filter', 'closed')->assertSee($ticket->code);
    }

    public function test_another_technicians_ticket_is_hidden(): void
    {
        ['ticket' => $ticket] = $this->workflow();
        $technician = User::factory()->create();
        $technician->assignRole('Técnico');

        $this->actingAs($technician);
        Livewire::test(ServiceDesk::class)->set('mine', false)->assertDontSee($ticket->code);
    }
}
