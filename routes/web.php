<?php

use App\Http\Controllers\ActressController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VideoController;
use App\Http\Middleware\AdminAuth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('admin/login', [AdminController::class, 'login'])->name('admin.login');
Route::post('admin/login', [AdminController::class, 'login'])->name('admin.login.submit');
Route::get('admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

Route::middleware(AdminAuth::class)->group(function () {
    Route::get('admin/videos', [VideoController::class, 'index'])->name('admin.videos');
    Route::post('admin/videos/import', [VideoController::class, 'import'])->name('admin.videos.import');
    Route::post('admin/videos/reindex', [VideoController::class, 'reindexKode'])->name('admin.videos.reindex');
    Route::get('admin/actresses', [ActressController::class, 'index'])->name('admin.actresses');
    Route::post('admin/actresses/scan', [ActressController::class, 'scan'])->name('admin.actresses.scan');
    Route::post('admin/actresses/clear', [ActressController::class, 'clear'])->name('admin.actresses.clear');
    Route::get('admin/api/actresses/pending', [ActressController::class, 'pending'])->name('admin.api.actresses.pending');
    Route::post('admin/api/actresses/result', [ActressController::class, 'result'])->name('admin.api.actresses.result');
    Route::get('admin/api/actresses/stats', [ActressController::class, 'stats'])->name('admin.api.actresses.stats');
    Route::get('admin', [AdminController::class, 'index'])->name('admin.index');
    Route::post('admin/store', [AdminController::class, 'store'])->name('admin.store');
    Route::post('admin/update', [AdminController::class, 'update'])->name('admin.update');
    Route::post('admin/delete', [AdminController::class, 'destroy'])->name('admin.destroy');
    Route::post('admin/import', [AdminController::class, 'import'])->name('admin.import');
    Route::get(
        'admin/actresses/bat-script',
        [ActressController::class, 'batScript']
    )->name('admin.actresses.bat-script');
});

// require __DIR__.'/auth.php';
