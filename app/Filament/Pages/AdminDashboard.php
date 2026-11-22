<?php

namespace App\Filament\Pages;

use App\Filament\Support\AdminOverview;
use Filament\Pages\Dashboard;

class AdminDashboard extends Dashboard
{
    protected static ?string $navigationLabel = 'Inicio';
    protected static ?string $title = 'Centro de administración';
    protected string $view = 'filament.pages.admin-dashboard';

    public function getHeading(): string
    {
        return '';
    }

    protected function getViewData(): array
    {
        return app(AdminOverview::class)->read();
    }
}
