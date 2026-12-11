<?php

use App\Modules\Workflow\UI\Controllers\ActivityPhotoController;
use App\Modules\Workflow\UI\Controllers\TechnicalPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/workflow/photos/{activity}/{photo}', ActivityPhotoController::class)
    ->whereNumber('activity')->whereNumber('photo')->middleware(['auth', 'throttle:60,1'])->name('workflow.photo');
Route::get('/workflow/reports/{report}/revisions/{revision}/evidence/{section}/{row}/{photo}', \App\Modules\TechnicalReports\UI\ReportEvidenceController::class)
    ->whereNumber(['report', 'revision', 'row', 'photo'])->whereIn('section', ['activities', 'components'])
    ->middleware(['auth', 'throttle:60,1'])->name('workflow.report-evidence');

Route::get('/workflow/reports/{report}/pdf/{generation}', TechnicalPdfController::class)
    ->whereNumber('report')->whereUuid('generation')->middleware(['auth', 'throttle:30,1'])->name('workflow.pdf');

Route::get('/operations/services/{service}/original-evidence/{activity?}', \App\Modules\Services\UI\Controllers\HistoricalReportEvidenceController::class)
    ->whereNumber(['service', 'activity'])->middleware('auth')->name('services.original-evidence');

Route::get('/operations/services/{service}/report', \App\Modules\Services\UI\Controllers\ServiceReportController::class)
    ->whereNumber('service')->middleware('auth')->name('services.report');

Route::get('/operations/services/{service}/documents/{document}', \App\Modules\Services\UI\Controllers\ServiceDocumentController::class)
    ->whereNumber('service')->whereNumber('document')->middleware(['auth', 'throttle:60,1'])->name('services.document');

Route::get('/operations/equipment/components/{component}/photos/{hash}', \App\Modules\Equipment\UI\Controllers\ComponentPhotoController::class)
    ->whereNumber('component')->where('hash', '[a-f0-9]{64}')
    ->middleware('auth')->name('equipment.component-photo');

Route::get('/operations/equipment/{equipment}/components.xlsx', \App\Modules\Equipment\UI\Controllers\ComponentExcelController::class)
    ->whereNumber('equipment')->middleware('auth')->name('equipment.components-excel');

Route::get('/operations/service-desk', \App\Modules\Workflow\UI\ServiceDesk::class)
    ->middleware('auth')->name('operations.service-desk');

foreach (array_keys(\App\Modules\Workflow\Configuration\Modules::all()) as $module) {
    Route::get('/operations/'.str_replace('_', '-', $module), match ($module) { 'clients' => \App\Modules\Clients\UI\ClientPage::class, 'equipment' => \App\Modules\Equipment\UI\EquipmentPage::class, 'tickets' => \App\Modules\Tickets\UI\TicketPage::class, 'services' => \App\Modules\Services\UI\ServicePage::class, 'activities' => \App\Modules\Activities\UI\ActivityPage::class, 'technical_reports' => \App\Modules\TechnicalReports\UI\TechnicalReportPage::class, default => \App\Modules\Workflow\UI\OperationsPage::class })
        ->defaults('module', $module)->middleware('auth')->name('operations.'.$module);
}

Route::get('/operations/services/{service}/detail-files/{file}', \App\Modules\Services\UI\Controllers\DetailFileController::class)
    ->whereNumber('service')->whereNumber('file')->middleware(['auth','throttle:60,1'])->name('services.detail-file');
