<?php

use App\Http\Controllers\Auth\LoginCodeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest:web')->group(function () {
    Route::get('/connexion/code', [LoginCodeController::class, 'show'])
        ->name('auth.code.show')
        ->block(10, 10);

    Route::post('/connexion/code', [LoginCodeController::class, 'verify'])
        ->middleware('throttle:10,1,login-code')
        ->name('auth.code.verify')
        ->block(10, 10);
    Route::post('/connexion/code/renvoyer', [LoginCodeController::class, 'resend'])
    ->middleware('throttle:5,1,login-code-resend')
    ->name('auth.code.resend')
    ->block(30, 10);
});