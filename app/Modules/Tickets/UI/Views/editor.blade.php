@include('components.record-editor.tabbed-detail', [
 'editorAriaLabel' => 'Información del ticket', 'editorLabel' => 'Ticket', 'editorPrefix' => 'ticket', 'editorManualDraft' => true, 'editorTabRelations' => ['services' => 'services'], 'editorFieldsView' => 'tickets::field',
 'canViewRelation' => $canViewServices, 'editorRelationComponent' => 'ticket-related-services',
 'editorRelationKey' => 'ticketId', 'editorDraftMessage' => 'Completa el asunto y la asignación para guardar el ticket y ver sus servicios.',
 'editorHint' => 'El código se genera al crear el ticket.',
])
