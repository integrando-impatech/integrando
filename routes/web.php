<?php

use App\Http\Controllers\Accounts\ConfirmEmailController;
use App\Http\Controllers\Accounts\LoginController;
use App\Http\Controllers\Accounts\MyDataController;
use App\Http\Controllers\Accounts\PasswordController;
use App\Http\Controllers\Accounts\SignUpController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/linha-do-tempo', [HomeController::class, 'timeline'])->name('timeline');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'show'])->name('login');
    Route::post('/entrar', [LoginController::class, 'login']);
    Route::get('/cadastro', [SignUpController::class, 'show'])->name('sign-up');
    Route::post('/cadastro', [SignUpController::class, 'signUp']);
});

Route::get('/confirmar-email', [ConfirmEmailController::class, 'show'])->name('confirm-email');
Route::post('/confirmar-email', [ConfirmEmailController::class, 'confirm']);
Route::post('/confirmar-email/reenviar', [ConfirmEmailController::class, 'resend']);
Route::get('/esqueci-a-senha', [PasswordController::class, 'forgot'])->name('forgot-password');
Route::post('/esqueci-a-senha', [PasswordController::class, 'sendLink']);
Route::get('/redefinir-senha', [PasswordController::class, 'choose'])->name('reset-password');
Route::post('/redefinir-senha', [PasswordController::class, 'reset']);

Route::middleware('auth')->group(function () {
    Route::post('/sair', [LoginController::class, 'logout']);
    Route::get('/meus-dados', [MyDataController::class, 'show'])->name('my-data');
    Route::put('/meus-dados', [MyDataController::class, 'update']);
    Route::put('/meus-dados/senha', [MyDataController::class, 'updatePassword']);
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/aluno', fn () => Inertia::render('Student'))->name('student');
});

Route::middleware(['auth', 'role:tutor'])->group(function () {
    Route::get('/tutor', fn () => Inertia::render('Tutor'))->name('tutor');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', fn () => Inertia::render('Admin/Dashboard'))->name('admin');
});

// An unknown address also goes through the session, so that its error page knows who is logged in.
Route::fallback(fn () => abort(404));
