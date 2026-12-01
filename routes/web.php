<?php

use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest:web')->group(function () {

    // Inscription
    Route::get('/inscription', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/inscription', [RegisterController::class, 'store'])
        ->name('register.store');

    // Connexion
    Route::get('/connexion', [LoginController::class, 'show'])
        ->name('login');

    Route::post('/connexion', [LoginController::class, 'login'])
        ->name('login.submit');

    // Vérification du code
    Route::get('/connexion/code', [LoginCodeController::class, 'show'])
        ->name('auth.code.show')
        ->block(10, 10);

    Route::post('/connexion/code', [LoginCodeController::class, 'verify'])
        ->middleware('throttle:10,1,login-code')
        ->name('auth.code.verify')
        ->block(10, 10);

    // Renvoyer le code
    Route::post('/connexion/code/renvoyer', [LoginCodeController::class, 'resend'])
        ->middleware('throttle:5,1,login-code-resend')
        ->name('auth.code.resend')
        ->block(30, 10);
});

// Déconnexion
Route::post('/deconnexion', [LoginController::class, 'logout'])
    ->middleware('auth:web')
    ->name('logout');