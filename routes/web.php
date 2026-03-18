<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Admin-initiated backup download (generates a 30-min pre-signed R2 URL)
Route::middleware(['web', 'auth'])->get(
    '/admin/backups/{backup}/download',
    function (\App\Models\Backup $backup) {
        abort_unless($backup->status === 'stored', 404);
        return redirect($backup->getDownloadUrl());
    }
)->name('admin.backups.download');
