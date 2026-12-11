<?php

namespace App\Modules\Equipment\UI;

use App\Modules\Workflow\UI\TabbedRecordPage;
use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Equipment\Configuration\{Columns, TableColumns};
use App\Modules\Equipment\Models\EquipmentComponent;
use App\Modules\Equipment\Queries\{EquipmentQuery, EquipmentOptions};
use App\Modules\Equipment\Actions\SaveEquipment;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

class EquipmentPage extends TabbedRecordPage
{
    public string $name = '';
    public string $brand_id = '';
    public string $equipment_model_id = '';
    public string $catalogSearch = '';
    public string $serial = '';
    public string $status = 'operational';
    public string $ninox_advisor_override = '';
    public string $sales_advisor_id = '';
    public string $principal_component_id = '';
    public string $advisorSearch = '';
    public string $client_id = '';
    public string $institution_id = '';
    public string $location = '';
    public string $clientSearch = '';
    public string $institutionSearch = '';
    #[Locked] public string $statusFilter = '';

    protected function viewModule(): string { return 'equipment'; }
    protected function relatedModules(): array { return ['tickets', 'maintenance_plans', 'equipment']; }
    protected function relatedModule(): string { return 'tickets'; }
    protected function defaultViews(): array { return Columns::views(); }
    protected function applyViewFilter(string $value): void { $this->statusFilter = $value; }

    protected function viewFields(): array
    {
        $columns = Columns::columns();
        if (! Permissions::allows('clients')) { unset($columns['client']); }
        if (! Permissions::allows('tickets')) { unset($columns['tickets']); }
        return $columns;
    }

    protected function tableColumns(): array { return array_intersect_key(TableColumns::definitions(), $this->viewFields()); }

    public function resetColumns(): void
    {
        $this->visibleColumns = array_values(array_intersect(['name', 'code', 'serial', 'client', 'institution', 'status'], array_keys($this->viewFields())));
        $this->saveViewSettings();
    }

    public function updated(string $property): void
    {
        parent::updated($property);
        if ($property === 'brand_id') { $this->equipment_model_id = ''; }
    }

    protected function fillRecord(Model $record): void
    {
        parent::fillRecord($record); $this->advisorSearch = ''; $this->clientSearch = ''; $this->institutionSearch = ''; $this->catalogSearch = '';
    }

    protected function resetRecord(): void
    {
        parent::resetRecord(); $this->clientSearch = ''; $this->institutionSearch = ''; $this->catalogSearch = ''; $this->advisorSearch = '';
    }

    protected function persistRecord(): Model
    {
        $data = $this->recordData();
        foreach (['client_id', 'institution_id', 'sales_advisor_id', 'principal_component_id', 'ninox_advisor_override'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        return app(SaveEquipment::class)->execute([...$data, 'lock_version' => $this->lockVersion], $this->editingId);
    }

    public function render()
    {
        $receivedDetails = \App\Modules\Equipment\Queries\ReceivedEquipmentDetails::get($this->formOpen ? $this->editingId : null);
        $components = $this->formOpen && $this->editingId
            ? EquipmentComponent::where('equipment_id', $this->editingId)->get()
                ->sortBy(fn (EquipmentComponent $component) => $component->source_id ?? 'local-'.$component->name, SORT_NATURAL)
            : collect();
        $principalComponents = \App\Modules\Equipment\Queries\PrincipalComponent::matches($components, $this->principal_component_id);
        $principalStatus = \App\Modules\Equipment\Queries\PrincipalComponent::status($principalComponents);
        $canManage = Permissions::allows('equipment', 'manage');
        $items = app(EquipmentQuery::class)->records($this->search, $this->statusFilter);
        $table = $this->prepareTable($items);
        $componentBlockKey = hash('sha256', 'equipment-components:'.$this->editingId);
        $visibleComponents = $this->tableBlock($componentBlockKey, $components);

        return view('equipment::page', array_merge(compact('items', 'componentBlockKey', 'visibleComponents'), $this->operationViewsData(), $table, EquipmentEditor::configuration($this->editingId && !$canManage), [
             'brandOptions' => \App\Modules\Catalogs\Queries\CatalogOptions::get('brands', $this->catalogSearch, $this->brand_id),
            'modelOptions' => \App\Modules\Catalogs\Queries\CatalogOptions::get('equipment_models', $this->catalogSearch, $this->equipment_model_id, (int)$this->brand_id ?: null),
            'manufacturerName' => $this->brand_id ? \App\Modules\Brands\Models\Brand::find($this->brand_id)?->manufacturer?->name : null,
            'editorRelations' => ['equipment' => ['allowed' => true, 'component' => 'equipment-relations', 'key' => 'equipmentId'], 'tickets' => ['allowed' => Permissions::allows('tickets'), 'component' => 'equipment-related-tickets', 'key' => 'equipmentId'],
                'maintenance_plans' => ['allowed' => \App\Modules\MaintenancePlans\Configuration\Permissions::allows(), 'component' => 'equipment-maintenance-plans', 'key' => 'equipmentId']],
            'receivedDetails' => $receivedDetails, 'components' => $components,
            'principalComponents' => $principalComponents, 'principalStatus' => $principalStatus,
            'ninoxAdvisorOptions' => \App\Modules\Equipment\Queries\NinoxAdvisorOptions::all(),
            'advisorOptions' => $this->formOpen && $canManage
                ? \App\Models\User::where(fn ($query) => $query
                    ->where(fn ($active) => $active->where('is_active', true)->where('name', 'like', '%'.trim($this->advisorSearch).'%'))
                    ->orWhere('id', (int) $this->sales_advisor_id))
                    ->orderByRaw('case when id = ? then 0 else 1 end', [(int) $this->sales_advisor_id])->orderBy('name')->limit(30)->pluck('name', 'id')
                : [],
            'equipmentAdvisor' => $this->formOpen && $this->editingId
                ? \App\Modules\Workflow\Queries\VisibleRecords::query('equipment')->findOrFail($this->editingId)->salesAdvisor?->name : null,
            'canManage' => $canManage, 'canViewTickets' => Permissions::allows('tickets'),
            'clientOptions' => $this->formOpen ? EquipmentOptions::clients($this->clientSearch, $this->client_id) : [],
            'institutionOptions' => $this->formOpen ? EquipmentOptions::institutions($this->institutionSearch, $this->institution_id) : []]))->layout('components.layouts.app');
    }
}
