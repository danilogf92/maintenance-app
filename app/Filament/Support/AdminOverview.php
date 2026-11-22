<?php

namespace App\Filament\Support;

use App\Filament\Resources\BrandSettings\BrandSettingResource;
use App\Filament\Resources\Institutions\InstitutionResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\UiColors\UiColorResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\UI\DataManagementPage;
use App\Modules\ReportTemplates\UI\ReportTemplateResource;

class AdminOverview
{
    public function read(): array
    {
        $cards = [];
        foreach ($this->sections() as [$resource, $title, $description, $icon, $tone]) {
            $allowed = $resource === DataManagementPage::class
                ? $resource::canAccess() : $resource::canViewAny();
            if (!$allowed) {
                continue;
            }
            $cards[] = compact('title', 'description', 'icon', 'tone') + [
                'url' => $resource::getUrl(panel: 'admin'),
            ];
        }

        $metrics = [];
        if (UserResource::canViewAny()) {
            $metrics[] = ['label' => 'Usuarios activos', 'value' => User::where('is_active', true)->count(),
                'detail' => 'Cuentas habilitadas', 'icon' => 'heroicon-o-users'];
        }
        if (RoleResource::canViewAny()) {
            $metrics[] = ['label' => 'Roles definidos', 'value' => RoleResource::getModel()::count(),
                'detail' => 'Perfiles de acceso', 'icon' => 'heroicon-o-shield-check'];
        }
        if (ReportTemplateResource::canViewAny()) {
            $metrics[] = ['label' => 'Plantillas de informes', 'value' => ReportTemplateResource::getModel()::count(),
                'detail' => 'Formatos disponibles', 'icon' => 'heroicon-o-document-text'];
        }

        return ['cards' => $cards, 'metrics' => $metrics,
            'latestOperation' => auth()->user()->hasRole('SuperAdmin') ? DataOperation::latest()->first() : null];
    }

    private function sections(): array
    {
        return [
            [DataManagementPage::class, 'Gestión de datos', 'Importaciones, avances y resultados.', 'heroicon-o-circle-stack', 'mint'],
            [UserResource::class, 'Usuarios', 'Personas y acceso a la plataforma.', 'heroicon-o-users', 'blue'],
            [RoleResource::class, 'Roles y permisos', 'Define qué puede hacer cada perfil.', 'heroicon-o-shield-check', 'violet'],
            [ReportTemplateResource::class, 'Plantillas de informes', 'Diseña los formatos de tus reportes.', 'heroicon-o-document-text', 'amber'],
            [InstitutionResource::class, 'Instituciones', 'Organizaciones vinculadas a los usuarios.', 'heroicon-o-building-office-2', 'blue'],
            [BrandSettingResource::class, 'Marca de la plataforma', 'Nombre e imagen de tu aplicación.', 'heroicon-o-paint-brush', 'rose'],
            [UiColorResource::class, 'Colores', 'Personaliza los colores de los botones.', 'heroicon-o-swatch', 'violet'],
        ];
    }
}
