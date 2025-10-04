<?php

use App\Http\Controllers\ShoutController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


Route::get('/', function () {
    return Inertia::render('Home');
});

require __DIR__ . '/auth.php';

Route::get('/users', [UserController::class, 'index'])->middleware('auth');
Route::get('/user/{user_name}', [UserController::class, 'show'])->middleware('auth');
Route::get('/user/{user_name}/shouts/', [ShoutController::class, 'show'])->middleware('auth');
Route::get('/shouts', [ShoutController::class, 'index']);

