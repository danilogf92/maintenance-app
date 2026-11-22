<?php
namespace App\Modules\DataManagement\Operations;

class OperationCache
{
    public function invalidate(): void
    {
        app(\App\Support\Cache\PageDataCache::class)->invalidate('users', 'institutions', 'institution-options',
            'brand', 'palette', 'clients', 'equipment', 'tickets', 'services', 'activities', 'technical_reports', 'field_engineers');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
