@include('components.record-editor.tabbed-detail', [
 'editorAriaLabel' => 'Información del equipo', 'editorLabel' => 'Equipo', 'editorPrefix' => 'equipment', 'editorHideReadOnlyLabel' => true, 'editorHideCodeOn' => $canManage ? ['location'] : ['location', 'general'], 'editorFieldsView' => 'equipment::field',
 'canViewRelation' => $canViewTickets, 'editorRelationComponent' => 'equipment-related-tickets',
 'editorRelationKey' => 'equipmentId', 'editorDraftMessage' => 'Completa General y Ubicación para guardar el equipo y ver sus tickets.',
 'editorHint' => 'Para crear el equipo completa el nombre y selecciona cliente e institución en Ubicación.',
])

@once
<style>
.equipment-editor #equipment-pane-general > .record-editor-section,
.equipment-editor #equipment-pane-location > .record-editor-section {
 background:#fff;border:1px solid #d9e3ed;border-radius:16px;padding:clamp(.85rem,2.5cqw,1.4rem);
 box-shadow:0 4px 14px rgb(15 23 42 / .05);
}
.equipment-editor #equipment-pane-general > .record-editor-section + .record-editor-section{margin-top:.85rem}
.equipment-editor #equipment-pane-general .record-editor-section h3{
 display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;font-size:.95rem;font-weight:700;
}
.equipment-editor #equipment-pane-general .record-editor-section h3::before{
 content:"";width:3px;height:1rem;border-radius:4px;background:var(--ui-primary);
}
.equipment-editor :is(#equipment-pane-general,#equipment-pane-location) .record-editor-field label{font-weight:600}
.equipment-editor :is(#equipment-pane-general,#equipment-pane-location) .record-editor-field :is(input,select){min-height:44px}
.equipment-editor #equipment-pane-general .record-editor-field details :is(input,select){margin-top:.45rem}
.equipment-editor .record-editor-tabs button.is-active{background:var(--ui-wash)}
.dark .equipment-editor #equipment-pane-general > .record-editor-section,
.dark .equipment-editor #equipment-pane-location > .record-editor-section{background:#101c2c;border-color:#324258}
@container record-editor-content (max-width:600px){
 .equipment-editor :is(#equipment-pane-general,#equipment-pane-location) .record-editor-field-grid{grid-template-columns:minmax(0,1fr)}
}
</style>
@endonce
