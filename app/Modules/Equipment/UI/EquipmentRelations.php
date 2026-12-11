<?php

namespace App\Modules\Equipment\UI;

use App\Models\{BrandSetting, Institution, User};
use App\Modules\Clients\Models\Client;
use App\Modules\Contacts\Models\Contact;
use App\Modules\DataManagement\Configuration\EquipmentHistories;
use App\Modules\DataManagement\Models\EquipmentHistory;
use App\Modules\DataManagement\Support\HistoryValue;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule, ValidationException};
use Livewire\Attributes\Locked;
use Livewire\Component;

class EquipmentRelations extends Component
{
    #[Locked] public int $equipmentId;
    public string $componentName = '';
    public string $componentSerial = '';
    public string $componentSource = '';
    public string $contactSearch = '';
    public string $contactId = '';
    public string $contactSource = '';
    public string $advisorId = '';
    public string $advisorSearch = '';

    public function boot(): void
    {
        Permissions::authorize('equipment');
    }

    public function mount(int $equipmentId): void
    {
        $this->equipmentId = $equipmentId;
        $this->advisorId = (string) $this->equipment()->sales_advisor_id;
    }

    public function addComponent(): void
    {
        Permissions::authorize('equipment', 'manage');
        $this->componentName = trim($this->componentName);
        $this->validate(['componentName' => 'required|string|max:160', 'componentSerial' => 'nullable|string|max:100']);
        DB::transaction(function () {
            $equipment = $this->equipment(true);
            $source = $this->reference($equipment, 'equipment_components', 'componentSource');
            if ($source && $equipment->components()->where('source_id', $source)->exists()) {
                throw ValidationException::withMessages(['componentSource' => 'Esta referencia ya tiene un componente vinculado.']);
            }
            $equipment->components()->create([
                'name' => $this->componentName, 'serial' => $this->componentSerial ?: null, 'source_id' => $source,
            ]);
        });
        $this->reset('componentName', 'componentSerial', 'componentSource');
    }

    public function linkContact(): void
    {
        Permissions::authorize('equipment', 'manage');
        Permissions::authorize('contacts');
        $this->validate(['contactId' => ['required', 'integer', Rule::exists('contacts', 'id')->where('active', true)]]);
        DB::transaction(function () {
            $equipment = $this->equipment(true);
            $source = $this->reference($equipment, 'conctacts_users', 'contactSource');
            if ($source && $equipment->contacts()->wherePivot('source_id', $source)->whereKeyNot($this->contactId)->exists()) {
                throw ValidationException::withMessages(['contactSource' => 'Esta referencia ya corresponde a otro contacto.']);
            }
            if ($source) {
                $equipment->contacts()->syncWithoutDetaching([$this->contactId => ['source_id' => $source]]);
            } else {
                $equipment->contacts()->syncWithoutDetaching([$this->contactId]);
            }
        });
        $this->reset('contactId', 'contactSearch', 'contactSource');
    }

    public function assignAdvisor(): void
    {
        Permissions::authorize('equipment', 'manage');
        $this->validate(['advisorId' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)]]);
        DB::transaction(function () {
            $this->equipment(true)->update(['sales_advisor_id' => $this->advisorId === '' ? null : (int) $this->advisorId]);
        });
    }

    private function equipment(bool $lock = false): Equipment
    {
        return VisibleRecords::query('equipment')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($this->equipmentId);
    }

    private function reference(Equipment $equipment, string $key, string $field): ?string
    {
        $value = trim($this->{$field});
        if ($value === '') { return null; }
        $references = HistoryValue::references($equipment->receivedSource?->payload[$key] ?? null) ?? [];
        if (!in_array($value, $references, true)) {
            throw ValidationException::withMessages([$field => 'Selecciona una referencia recibida para este equipo.']);
        }
        return $value;
    }

    public function render()
    {
        $equipment = $this->equipment();
        $source = $equipment->receivedSource?->payload ?? [];
        $histories = [];
        foreach (EquipmentHistories::all() as $entity => $definition) {
            $isClient = $definition['column'] === 'client_id';
            $rows = EquipmentHistory::forEntity($entity)->newQuery()->where('equipment_id', $equipment->id)
                ->orderBy('assigned_at')->orderBy('source_id')
                ->get(['id', 'source_id', $definition['column'], 'assigned_at', 'date_only', 'issues']);
            $showNames = $isClient ? Permissions::allows('clients') : auth()->user()->can(\App\Modules\Institutions\Configuration\Permissions::MANAGE);
            $names = $showNames
                ? ($isClient ? Client::query() : Institution::query())->whereIn('id', $rows->pluck($definition['column'])->filter())->pluck('name', 'id')
                : collect();
            $histories[$definition['reverse']] = [
                'rows' => $rows, 'names' => $names, 'column' => $definition['column'],
                'pending' => array_diff(HistoryValue::references($source[$definition['reverse']] ?? null) ?? [], $rows->pluck('source_id')->all()),
            ];
        }
        $canManageRelations = Permissions::allows('equipment', 'manage');
        $canViewContacts = Permissions::allows('contacts');

        return view('equipment::relations', [
            'histories' => $histories, 'components' => $equipment->components()->orderBy('name')->get(),
            'contacts' => $canViewContacts ? $equipment->contacts()->orderBy('contacts.name')->get() : collect(),
            'advisor' => $equipment->salesAdvisor, 'source' => $source, 'company' => BrandSetting::current()?->name,
            'canManageRelations' => $canManageRelations, 'canViewContacts' => $canViewContacts,
            'contactOptions' => $canManageRelations && $canViewContacts && trim($this->contactSearch) !== ''
                ? Contact::where('active', true)->where('name', 'like', '%'.trim($this->contactSearch).'%')->orderBy('name')->limit(20)->get(['id', 'name'])
                : collect(),
            'advisorOptions' => $canManageRelations
                ? User::where('is_active', true)->where(fn ($query) => $query
                    ->where('name', 'like', '%'.trim($this->advisorSearch).'%')
                    ->orWhere('id', (int) $this->advisorId))->orderByRaw('case when id = ? then 0 else 1 end', [(int) $this->advisorId])
                    ->orderBy('name')->limit(20)->get(['id', 'name'])
                : collect(),
        ]);
    }
}
