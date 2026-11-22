<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\DataManagement\Models\DataOperation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootWorkflow();
    }

    public function test_home_displays_authorized_links_real_counts_and_latest_operation(): void
    {
        DataOperation::create(['id' => (string) Str::uuid(), 'operation' => 'import', 'status' => 'failed',
            'requested_by' => $this->admin->id, 'protected_user_id' => $this->admin->id, 'version' => '11.68.0', 'context' => [], 'issues' => [], 'summary' => []]);
        $this->get('/admin')->assertOk()->assertSee('TU CENTRO DE CONTROL', false)
            ->assertSee('¿Qué quieres gestionar?')->assertSee('Usuarios activos')->assertSee('Roles definidos')
            ->assertSee('Importación de datos')->assertSee('Requiere revisión')
            ->assertSee('/admin/gestion-de-datos')->assertSee('admin-dashboard.css?v=11.68.0', false);
    }

    public function test_limited_admin_does_not_receive_unauthorized_cards_counts_or_operation_state(): void
    {
        $user = User::factory()->create(['can_access_admin' => true]);
        $user->givePermissionTo(['panel.access', 'data_management.view']);
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('/admin/gestion-de-datos')
            ->assertDontSee('Usuarios activos')->assertDontSee('Roles definidos')
            ->assertDontSee('Cuentas habilitadas')->assertDontSee('ÚLTIMA OPERACIÓN');
    }

    public function test_admin_without_section_permissions_gets_clear_empty_state(): void
    {
        $user = User::factory()->create(['can_access_admin' => true]);
        $user->givePermissionTo('panel.access');
        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('Tu cuenta no tiene secciones administrativas asignadas.')
            ->assertDontSee('Usuarios activos')->assertDontSee('/admin/gestion-de-datos');
    }

    public function test_admin_resource_lists_and_grouped_user_form_render(): void
    {
        foreach (['users', 'roles', 'institutions', 'brand-settings', 'ui-colors', 'report-templates'] as $slug) {
            $this->get('/admin/'.$slug)->assertOk();
        }
        $this->get('/admin/users/create')->assertOk()->assertSee('Datos de la persona')->assertSee('Acceso y seguridad');
        $this->get('/admin/users/'.$this->admin->id.'/edit')->assertOk()->assertSee('Acceso y seguridad');
        $this->get('/admin/roles/create')->assertOk()->assertSee('Perfil de acceso');
    }

    public function test_normal_users_cannot_open_administration(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
