<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\WargaController;
use Illuminate\Support\Facades\Route;
use App\Models\AuditLog;
use App\Models\Upload;
use App\Models\Warga;


/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // Halaman Login
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    // Throttle per IP: rate limiter di controller di-key per username, sehingga
    // 30 username berbeda dari satu IP tidak pernah kena batas (password spraying).
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('login.process');
});


/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
|
| Semua route di bawah ini membutuhkan autentikasi.
|
*/

Route::middleware('auth')->group(function () {
/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {
    return response()->view('dashboard', [
        'totalWarga' => Warga::count(),
        'totalUploads' => Upload::count(),
        'recentActivities' => auth()->user()->isAdministrator()
            ? AuditLog::with('user')->latest('created_at')->limit(6)->get()
            : collect(),
    ]);
})->name('dashboard');


/*
|--------------------------------------------------------------------------
| Area Administrator
|--------------------------------------------------------------------------
*/

Route::get('/admin-area', function () {
    return response()->view('dashboard', [
        'accessArea' => 'Administrator',
        'totalWarga' => Warga::count(),
        'totalUploads' => Upload::count(),
        'recentActivities' => AuditLog::with('user')
            ->latest('created_at')
            ->limit(6)
            ->get(),
    ]);
})
    ->middleware('role:administrator')
    ->name('admin.area');


/*
|--------------------------------------------------------------------------
| Area Operator
|--------------------------------------------------------------------------
*/

Route::get('/operator-area', function () {
    return response()->view('dashboard', [
        'accessArea' => 'Operator',
        'totalWarga' => Warga::count(),
        'totalUploads' => Upload::count(),
        'recentActivities' => collect(),
    ]);
})
    ->middleware('role:administrator,operator')
    ->name('operator.area');


    /*
    |--------------------------------------------------------------------------
    | Area Warga
    |--------------------------------------------------------------------------
    */

    Route::get('/warga-area', function () {
        return view('warga-area');
    })
        ->middleware('role:warga')
        ->name('warga.area');



    /*
    |--------------------------------------------------------------------------
    | Audit Log
    |--------------------------------------------------------------------------
    |
    | Hanya Administrator yang dapat melihat audit log.
    |
    */

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:administrator')
        ->name('audit_logs.index');


    /*
    |--------------------------------------------------------------------------
    | CRUD Data Warga
    |--------------------------------------------------------------------------
    |
    | Administrator dan Operator:
    | - melihat data
    | - menambah data
    | - melihat detail
    | - mengedit data
    | - upload dokumen
    |
    | Administrator saja:
    | - menghapus data
    |
    */

    Route::middleware('role:administrator,operator')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Resource Data Warga
        |--------------------------------------------------------------------------
        */

        Route::resource('warga', WargaController::class)
            ->except(['destroy']);


        /*
        |--------------------------------------------------------------------------
        | Upload Dokumen Warga
        |--------------------------------------------------------------------------
        */

        Route::post('/warga/{warga}/upload', [UploadController::class, 'store'])
            ->name('warga.upload');


        /*
        |--------------------------------------------------------------------------
        | Hapus Data Warga
        |--------------------------------------------------------------------------
        |
        | Hanya Administrator.
        |
        */

        Route::delete('/warga/{warga}', [WargaController::class, 'destroy'])
            ->middleware('role:administrator')
            ->name('warga.destroy');

/*
|--------------------------------------------------------------------------
| Download Dokumen
|--------------------------------------------------------------------------
*/

Route::get('/uploads/{upload}/download', [UploadController::class, 'download'])
    ->name('warga.upload.download');

    /*
|--------------------------------------------------------------------------
| Hapus Dokumen
|--------------------------------------------------------------------------
|
| Hanya Administrator.
|
*/

Route::delete('/uploads/{upload}', [UploadController::class, 'destroy'])
    ->middleware('role:administrator')
    ->name('warga.upload.destroy');

    });

});