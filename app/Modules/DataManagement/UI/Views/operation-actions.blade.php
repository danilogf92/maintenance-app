<div class="dm-action-grid">
 <article class="dm-action-card">
  <span class="admin-shortcut-icon admin-tone-mint"><x-filament::icon icon="heroicon-o-arrow-up-tray" /></span>
  <h4>Trae tus datos</h4><p>Carga la información de la carpeta conectada y revisa el avance.</p>
  <x-filament::button wire:click="startOperation('import', true)" wire:loading.attr="disabled" :disabled="$busy" outlined>Importar equipos e historiales</x-filament::button>
  <x-filament::button wire:click="startOperation('import', false, true)" wire:loading.attr="disabled" :disabled="$busy" outlined>Importar informes y detalles de Ninox</x-filament::button>
  <x-filament::button wire:click="startOperation('import')" wire:loading.attr="disabled" :disabled="$busy" icon="heroicon-o-arrow-up-tray">Importar datos</x-filament::button>
 </article>
 <article class="dm-action-card">
  <span class="admin-shortcut-icon admin-tone-blue"><x-filament::icon icon="heroicon-o-beaker" /></span>
  <h4>Prueba la plataforma</h4><p>Crea ejemplos con códigos SEED-, sin duplicar ni sobrescribir fichas existentes.</p>
  <x-filament::button wire:click="startOperation('seed')" wire:loading.attr="disabled" :disabled="$busy" color="gray" icon="heroicon-o-plus">Seed de datos</x-filament::button>
 </article>
 <article class="dm-action-card dm-action-danger">
  <span class="admin-shortcut-icon admin-tone-rose"><x-filament::icon icon="heroicon-o-trash" /></span>
  <h4>Vacía la base de datos</h4><p>Elimina los datos y conserva la cuenta protegida. Requiere confirmación.</p>
  <x-filament::button wire:click="requestErase" wire:loading.attr="disabled" :disabled="$busy" color="danger" outlined icon="heroicon-o-trash">Borrar datos</x-filament::button>
 </article>
</div>
<div class="dm-source-bar"><x-filament::icon icon="heroicon-o-folder" /><div><strong>Origen conectado</strong><p>{{ app(\App\Modules\DataManagement\Operations\SourceConnection::class)->label() }}</p></div></div>
<p class="dm-help">La carpeta se configura en data/configuracion.ini. Las cuentas de ejemplo quedan inactivas.</p>
