<?php

use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BirthRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeathRegistrationController;
use App\Http\Controllers\FetalDeathRegistrationController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MarriageRegistrationController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecordCertificationController;
use App\Http\Controllers\RecordDocumentController;
use App\Http\Controllers\RecordWorkflowController;
use App\Http\Controllers\RegistryBookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', fn (): RedirectResponse => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/notifications/read', [ProfileController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::resource('birth', BirthRegistrationController::class)->except(['destroy']);
    Route::get('/birth/{birth}/print', [BirthRegistrationController::class, 'print'])->name('birth.print');

    Route::resource('marriage', MarriageRegistrationController::class)->except(['destroy']);
    Route::get('/marriage/{marriage}/print', [MarriageRegistrationController::class, 'print'])->name('marriage.print');

    Route::resource('death', DeathRegistrationController::class)->except(['destroy']);
    Route::get('/death/{death}/print', [DeathRegistrationController::class, 'print'])->name('death.print');

    Route::resource('fetal-death', FetalDeathRegistrationController::class)->except(['destroy']);
    Route::get('/fetal-death/{fetal_death}/print', [FetalDeathRegistrationController::class, 'print'])->name('fetal-death.print');

    Route::post('/records/{record}/submit-review', [RecordWorkflowController::class, 'submitForReview'])->name('records.submit-review');
    Route::post('/records/{record}/verify', [RecordWorkflowController::class, 'verify'])->name('records.verify');
    Route::post('/records/{record}/void', [RecordWorkflowController::class, 'void'])->name('records.void');
    Route::post('/records/{record}/annotate', [RecordWorkflowController::class, 'annotate'])->name('records.annotate');

    Route::post('/records/{record}/certifications', [RecordCertificationController::class, 'store'])->name('records.certifications.store');
    Route::get('/certifications/{certification}/print', [RecordCertificationController::class, 'print'])->name('certifications.print');
    Route::get('/certifications/{certification}/pdf', [RecordCertificationController::class, 'pdf'])->name('certifications.pdf');

    Route::get('/records/{record}/documents', [RecordDocumentController::class, 'index'])->name('records.documents.index');
    Route::post('/records/{record}/documents', [RecordDocumentController::class, 'store'])->name('records.documents.store');
    Route::get('/documents/{document}/preview', [RecordDocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/{document}/download', [RecordDocumentController::class, 'download'])->name('documents.download');
    Route::post('/documents/{document}/detach', [RecordDocumentController::class, 'detach'])->name('documents.detach');

    Route::resource('registry-books', RegistryBookController::class)->except(['destroy']);

    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');
    Route::get('/search/export', [GlobalSearchController::class, 'exportCsv'])->name('search.export');

    Route::get('/persons', [PersonController::class, 'index'])->name('persons.index');
    Route::get('/persons/{person}', [PersonController::class, 'show'])->name('persons.show');
    Route::post('/persons/{person}/link', [PersonController::class, 'linkParticipant'])->name('persons.link');

    Route::get('/locations/children', [LocationController::class, 'children'])->name('locations.children');
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    Route::post('/locations/{location}/toggle', [LocationController::class, 'toggle'])->name('locations.toggle');
    Route::post('/locations/import', [LocationController::class, 'importCsv'])->name('locations.import');

    Route::get('/maintenance/{entity?}', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/maintenance/{entity}', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::put('/maintenance/{entity}/{id}', [MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::post('/maintenance/{entity}/{id}/toggle', [MaintenanceController::class, 'toggle'])->name('maintenance.toggle');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::resource('users', UserManagementController::class)->except(['show', 'destroy']);
    Route::post('/users/{user}/toggle', [UserManagementController::class, 'toggleStatus'])->name('users.toggle');
    Route::post('/users/{user}/unlock', [UserManagementController::class, 'unlock'])->name('users.unlock');
    Route::put('/roles/{role}/permissions', [UserManagementController::class, 'updateRolePermissions'])->name('roles.permissions.update');

    Route::get('/audit-trails', [AuditTrailController::class, 'index'])->name('audit.index');

    Route::get('/settings', [SystemSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SystemSettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/licenses', [SystemSettingsController::class, 'storeLicense'])->name('settings.licenses.store');
    Route::post('/settings/licenses/{license}/status', [SystemSettingsController::class, 'updateLicenseStatus'])->name('settings.licenses.status');

    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::post('/backups/{backup}/verify', [BackupController::class, 'verify'])->name('backups.verify');
    Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
});
