@include('components.record-editor.tabbed-detail', [
 'editorAriaLabel' => 'Información del informe', 'editorLabel' => 'Informe', 'editorPrefix' => 'service', 'editorFieldsView' => 'services::field',
 'canViewRelation' => false, 'editorRelationComponent' => '', 'editorRelationKey' => 'serviceId',
 'editorRelations' => [
  'maintenance_protocols' => ['component' => 'service-protocols', 'key' => 'serviceId', 'allowed' => \App\Modules\MaintenanceProtocols\Configuration\Permissions::allows()],
  'activities' => ['component' => 'service-related-activities', 'key' => 'serviceId', 'allowed' => \App\Modules\Workflow\Configuration\Permissions::allows('activities')],
  'source_details' => ['component' => 'service-source-details', 'key' => 'serviceId', 'allowed' => \App\Modules\Workflow\Configuration\Permissions::allows('services')],
 ],
 'editorDraftMessage' => 'Completa el ticket y los datos del servicio para guardar y consultar sus registros relacionados.',
 'editorHint' => 'Selecciona un ticket. El equipo y el técnico se obtienen de esa relación; el código se genera al guardar.',
])
