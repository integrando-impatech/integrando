<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/linha-do-tempo', [HomeController::class, 'timeline'])->name('timeline');

// An unknown address also goes through the session, so that its error page knows who is logged in.
Route::fallback(fn () => abort(404));
