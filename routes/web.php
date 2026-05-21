<?php

use App\Http\Controllers\BeritaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/sync', [BeritaController::class, 'sync'])->name('berita.sync');
Route::post('/berita/truncate', [BeritaController::class, 'truncate'])->name('berita.truncate');

