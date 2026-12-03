<?php

use App\Http\Controllers\Accounts\ConfirmEmailController;
use App\Http\Controllers\Accounts\LoginController;
use App\Http\Controllers\Accounts\MyDataController;
use App\Http\Controllers\Accounts\PasswordController;
use App\Http\Controllers\Accounts\SignUpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonRequestController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TutorController;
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
    Route::get('/aluno', [StudentController::class, 'show'])->name('student');
    Route::post('/aluno/aulas', [StudentController::class, 'bookLesson']);
    Route::delete('/aluno/aulas/{id}', [StudentController::class, 'cancelLesson'])->whereNumber('id');
    Route::post('/aluno/solicitacoes', [StudentController::class, 'sendLessonRequest']);
    Route::delete('/aluno/solicitacoes/{id}', [StudentController::class, 'cancelLessonRequest'])->whereNumber('id');
});

Route::middleware(['auth', 'role:tutor'])->group(function () {
    Route::get('/tutor', [TutorController::class, 'show'])->name('tutor');
    Route::put('/tutor/ensino', [TutorController::class, 'saveTeaching']);
    Route::put('/tutor/horarios', [TutorController::class, 'openSlots']);
    Route::delete('/tutor/horarios/{id}', [TutorController::class, 'removeSlot'])->whereNumber('id');
    Route::delete('/tutor/aulas/{id}', [TutorController::class, 'cancelLesson'])->whereNumber('id');
    Route::post('/solicitacoes/{id}/aceitar', [LessonRequestController::class, 'accept'])->whereNumber('id');
});

Route::get('/solicitacoes', [LessonRequestController::class, 'index'])->middleware(['auth', 'role:tutor,admin']);

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', fn () => Inertia::render('Admin/Dashboard'))->name('admin');
});

// An unknown address also goes through the session, so that its error page knows who is logged in.
Route::fallback(fn () => abort(404));
