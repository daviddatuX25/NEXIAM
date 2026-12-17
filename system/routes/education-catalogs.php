<?php

use App\Authorization\CapabilityCatalog;
use App\Http\Controllers\Setup\EducationCatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('setup/education-catalogs/{category}')
    ->name('setup.education-catalogs.')
    ->whereIn('category', ['schools', 'strands', 'previous_courses'])
    ->middleware('capability:'.CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE)
    ->group(function (): void {
        Route::get('/', [EducationCatalogController::class, 'index'])->name('index');
        Route::get('/create', [EducationCatalogController::class, 'create'])->name('create');
        Route::get('/{id}/edit', [EducationCatalogController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::post('/save', [EducationCatalogController::class, 'save'])->name('save');
        Route::post('/lifecycle', [EducationCatalogController::class, 'lifecycle'])->name('lifecycle');
        Route::post('/import', [EducationCatalogController::class, 'import'])->name('import');
    });
