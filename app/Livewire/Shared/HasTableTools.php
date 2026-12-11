<?php

namespace App\Livewire\Shared;

use App\Modules\Shared\RecordTable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

trait HasTableTools
{
    #[Locked]
    public array $tableFilters = [];

    #[Locked]
    public string $tableSort = '';

    #[Locked]
    public string $tableDirection = 'asc';

    #[Locked]
    public string $tableGroup = '';

    #[Locked]
    public array $tableBlockSizes = [];

    #[Locked]
    public string $tableResultKey = '';

    #[Locked]
    public bool $printFullTable = false;

    private const TABLE_BLOCK_SIZE = 40;

    public function loadTableBlock(string $key, int $shown): void
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $key) && $shown >= 0, 422);
        $current = $this->tableBlockSizes[$key] ?? self::TABLE_BLOCK_SIZE;
        if ($shown === $current) {
            $this->tableBlockSizes[$key] = $current + self::TABLE_BLOCK_SIZE;
        }
    }

    public function setFullTableForPrint(bool $full): void
    {
        $this->printFullTable = $full;
    }

    protected function tableBlock(string $key, Collection $items): Collection
    {
        return $this->printFullTable ? $items : $items->take($this->tableBlockSizes[$key] ?? self::TABLE_BLOCK_SIZE);
    }

    abstract protected function tableColumns(): array;

    protected function loadTableSettings(array $settings): void
    {
        $settings = app(RecordTable::class)->normalize($settings, $this->tableColumns());
        $this->tableFilters = $settings['filters'];
        $this->tableSort = $settings['sort'];
        $this->tableDirection = $settings['direction'];
        $this->tableGroup = $settings['group'];
    }

    protected function tableSettings(): array
    {
        return ['filters' => $this->tableFilters, 'sort' => $this->tableSort,
            'direction' => $this->tableDirection, 'group' => $this->tableGroup];
    }

    protected function persistTableSettings(): void
    {
        $this->viewQuery()->findOrFail($this->currentViewId)->update(['table_settings' => $this->tableSettings()]);
    }

    protected function assertColumnAction(string $column, string $action): void
    {
        abort_unless($this->tableColumns()[$column][$action] ?? false, 422, 'Acción no permitida en esta columna.');
    }

    public function filterColumn(string $column, string $value): void
    {
        $this->assertColumnAction($column, 'filterable');
        abort_if(mb_strlen($value) > 200, 422);
        if ($value === '') {
            unset($this->tableFilters[$column]);
        } else {
            $this->tableFilters[$column] = $value;
        }
        $this->persistTableSettings();
    }

    public function sortColumn(string $column, string $direction): void
    {
        $this->assertColumnAction($column, 'sortable');
        abort_unless(in_array($direction, ['asc', 'desc'], true), 422);
        $this->tableSort = $column;
        $this->tableDirection = $direction;
        $this->persistTableSettings();
    }

    public function groupColumn(string $column): void
    {
        $this->assertColumnAction($column, 'groupable');
        $this->tableGroup = $this->tableGroup === $column ? '' : $column;
        $this->persistTableSettings();
    }

    public function clearTableTools(): void
    {
        $this->loadTableSettings([]);
        $this->persistTableSettings();
    }

    protected function prepareTable(Collection $records): array
    {
        $settings = $this->tableSettings();
        $key = hash('sha256', serialize([$this->currentViewId, $this->search, $settings]));
        if ($key !== $this->tableResultKey) {
            $this->tableResultKey = $key;
            $this->tableBlockSizes = [];
        }

        $table = app(RecordTable::class)->prepare($records, $this->tableColumns(), $settings);
        $ids = $table['items']->pluck('id')->values();
        $index = $ids->search($this->editingId);
        $table['tableNavigation'] = [
            'first' => $ids->first(),
            'last' => $ids->last(),
            'next' => $index === false ? $ids->first() : $ids->get($index + 1),
            'previous' => $index === false ? $ids->last() : $ids->get($index - 1),
        ];

        foreach ($table['tableGroups'] as &$group) {
            $group['blockKey'] = hash('sha256', serialize([$key, $group['key']]));
            $group['total'] = $group['items']->count();
            $group['visibleItems'] = $this->tableBlock($group['blockKey'], $group['items']);
        }

        return $table;
    }
}
