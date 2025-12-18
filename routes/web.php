<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PetaClusterController;
use App\Http\Controllers\StatistikController;

/*
|--------------------------------------------------------------------------
| Web Routes - Struktur Final
|--------------------------------------------------------------------------
| Folder view berada di: resources/views/pages/
| CSS di: public/css/
| Controller hanya digunakan untuk halaman dinamis (peta & statistik)
|--------------------------------------------------------------------------
*/

// 🏠 Halaman Utama (Landing Page)
Route::view('/', 'pages.landing')->name('landing');

// ℹ️ Halaman Tentang
Route::view('/about', 'pages.about')->name('about');

// ✉️ Halaman Kontak
Route::view('/contact', 'pages.contact')->name('contact');

// 🗺️ Halaman Peta Cluster (dinamis dari GeoJSON)
Route::get('/peta-cluster', [PetaClusterController::class, 'index'])->name('peta.cluster');

// 📊 Halaman Statistik (dinamis dari GeoJSON)
Route::get('/statistik', [StatistikController::class, 'index'])->name('statistik');

// Halaman Kontak
Route::view('/contact', 'pages.contact')->name('contact');
