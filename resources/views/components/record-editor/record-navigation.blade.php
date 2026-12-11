<div class="ops-record-navigation" style="display:flex;align-items:center;gap:3px;"
    x-data="{
        navigationBusy: false,
        async openRecord(direction) {
            if (this.navigationBusy) return;
            const page = this.$el.closest('.ops-page');
            const navigation = page.querySelector('[data-table-navigation]')?.dataset.tableNavigation;
            const targetId = navigation ? JSON.parse(navigation)[direction] : null;
            if (!targetId) return;
            if (this.$wire.formOpen && Number(this.$wire.editingId) === targetId) return;
            const selectedTabId = this.$wire.formOpen
                ? page.querySelector('.ops-detail-panel [role=tab][aria-selected=true]')?.id
                : null;
            this.navigationBusy = true;
            try {
                // edit() saves and validates the current record in one request.
                await this.$wire.edit(targetId);
                if (selectedTabId && this.$wire.formOpen && Number(this.$wire.editingId) === targetId) {
                    await this.$nextTick();
                    const tabs = page.querySelectorAll('.ops-detail-panel [role=tab]');
                    const tab = Array.from(tabs).find(tab => tab.id === selectedTabId);
                    if (tab) {
                        tab.dispatchEvent(new CustomEvent('record-navigation-select'));
                        if (tab.dataset.recordRelation) await this.$wire.loadEditorRelation(tab.dataset.recordRelation);
                    }
                }
            } finally {
                this.navigationBusy = false;
            }
        }
    }">
    <button type="button" @click="openRecord('first')" :disabled="navigationBusy"
        title="Abrir primer registro" aria-label="Abrir primer registro"><x-ui.icon name="skip-back" /></button>
    <button type="button" @click="openRecord('previous')" :disabled="navigationBusy"
        title="Abrir registro anterior" aria-label="Abrir registro anterior"><x-ui.icon name="play-back" /></button>
    <button type="button" @click="openRecord('next')" :disabled="navigationBusy"
        title="Abrir registro siguiente" aria-label="Abrir registro siguiente"><x-ui.icon name="play-forward" /></button>
    <button type="button" @click="openRecord('last')" :disabled="navigationBusy"
        title="Abrir último registro" aria-label="Abrir último registro"><x-ui.icon name="skip-forward" /></button>
</div>
