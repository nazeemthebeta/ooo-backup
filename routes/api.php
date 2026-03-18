<?php

use App\Http\Controllers\Api\BackupController;
use App\Http\Middleware\AuthenticateProductToken;
use Illuminate\Support\Facades\Route;

Route::middleware(AuthenticateProductToken::class)->group(function () {
    Route::post('/backups/upload', [BackupController::class, 'upload']);
    Route::get('/backups', [BackupController::class, 'index']);
    Route::get('/backups/{id}/download', [BackupController::class, 'download']);
});
