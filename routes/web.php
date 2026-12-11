<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GoogleDriveController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Galeri klien (publik, lewat token)
// Parameter ketiga di throttle adalah awalan, supaya tiap route punya hitungan sendiri.
Route::get('/p/{token}', [GalleryController::class, 'show'])->name('gallery.show');
Route::get('/p/{token}/photos/{photo}/thumb', [GalleryController::class, 'thumb'])
    ->middleware('throttle:600,1,thumb')
    ->name('gallery.thumb');
Route::get('/p/{token}/photos/{photo}/large', [GalleryController::class, 'large'])
    ->middleware('throttle:300,1,large')
    ->name('gallery.large');
Route::post('/p/{token}/photos/{photo}/toggle', [GalleryController::class, 'toggle'])
    ->middleware('throttle:60,1,toggle')
    ->name('gallery.toggle');
Route::post('/p/{token}/photos/{photo}/note', [GalleryController::class, 'note'])
    ->middleware('throttle:120,1,note')
    ->name('gallery.note');
Route::post('/p/{token}/submit', [GalleryController::class, 'submit'])
    ->middleware('throttle:10,1,submit')
    ->name('gallery.submit');

// Hasil edit untuk klien (hanya aktif kalau proyek berstatus selesai)
Route::get('/p/{token}/results/download-all', [DeliveryController::class, 'downloadAll'])
    ->middleware('throttle:3,1,zip')
    ->name('delivery.download-all');
Route::get('/p/{token}/results/{deliverable}/thumb', [DeliveryController::class, 'thumb'])
    ->middleware('throttle:600,1,resultthumb')
    ->name('delivery.thumb');
Route::get('/p/{token}/results/{deliverable}/download', [DeliveryController::class, 'download'])
    ->middleware('throttle:30,1,resultdownload')
    ->name('delivery.download');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Bawaan Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Koneksi Google Drive
    Route::get('google/redirect', [GoogleDriveController::class, 'redirect'])->name('google.redirect');
    Route::get('google/callback', [GoogleDriveController::class, 'callback'])->name('google.callback');
    Route::post('google/disconnect', [GoogleDriveController::class, 'disconnect'])->name('google.disconnect');

    // Tampilan studio
    Route::get('studio', [StudioController::class, 'edit'])->name('studio.edit');
    Route::put('studio', [StudioController::class, 'update'])->name('studio.update');

    // Fotografer
    Route::resource('packages', PackageController::class)->except('show');
    Route::resource('projects', ProjectController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('projects/{project}/import-drive', [ProjectController::class, 'importDrive'])
        ->name('projects.import-drive');
    Route::post('projects/{project}/dummy-photos', [ProjectController::class, 'dummyPhotos'])
        ->name('projects.dummy-photos');
    Route::post('projects/{project}/unlock', [ProjectController::class, 'unlock'])
        ->name('projects.unlock');
    Route::get('projects/{project}/selections.csv', [ProjectController::class, 'exportCsv'])
        ->name('projects.export-csv');
    Route::post('projects/{project}/import-results', [DeliveryController::class, 'importResults'])
        ->name('projects.import-results');
    Route::post('projects/{project}/finish', [DeliveryController::class, 'finish'])
        ->name('projects.finish');
});

require __DIR__.'/auth.php';