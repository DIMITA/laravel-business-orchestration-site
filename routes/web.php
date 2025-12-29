<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentationController;

Route::get('/', [DocumentationController::class, 'home'])->name('home');
Route::get('/docs', [DocumentationController::class, 'index'])->name('docs.index');
Route::get('/docs/{slug}', [DocumentationController::class, 'show'])->name('docs.show');
Route::get('/search', [DocumentationController::class, 'search'])->name('search');
