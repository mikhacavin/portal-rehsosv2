<?php

use Illuminate\Support\Facades\Route;

// Prototipe: tambahkan middleware auth/policy ketika sudah terhubung backend.
Route::prefix('pit')->name('pit.')->group(function () {
    Route::view('', 'pit.pages.dashboard', ['page' => 'dashboard', 'pageTitle' => 'Dashboard'])->name('dashboard');
    Route::view('target-anggaran', 'pit.pages.target-anggaran', ['page' => 'performance', 'pageTitle' => 'Target dan Anggaran'])->name('target-anggaran');
    Route::view('timeline', 'pit.pages.timeline', ['page' => 'timeline', 'pageTitle' => 'Timeline'])->name('timeline');
    Route::view('direktori-tautan', 'pit.pages.direktori-tautan', ['page' => 'links', 'pageTitle' => 'Direktori Tautan'])->name('direktori-tautan');
    Route::view('pusat-dokumen', 'pit.pages.pusat-dokumen', ['page' => 'docs', 'pageTitle' => 'Pusat Dokumen'])->name('pusat-dokumen');
    Route::view('direktori-pejabat', 'pit.pages.direktori-pejabat', ['page' => 'people', 'pageTitle' => 'Direktori Pejabat'])->name('direktori-pejabat');
});
