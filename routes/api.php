<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PrivateNoteController;
use App\Http\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('jwt:access')->group(function (): void {
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::apiResource('notes', NoteController::class);

    Route::post('private/setup', [VaultController::class, 'setup'])->middleware('throttle:5,1');
    Route::post('private/unlock', [VaultController::class, 'unlock'])->middleware('throttle:5,1');
});

// The vault token carries the user id, so private data needs no access token.
Route::middleware('jwt:vault')->group(function (): void {
    Route::get('private/notes', [PrivateNoteController::class, 'index']);
    Route::post('private/notes', [PrivateNoteController::class, 'store']);
    Route::get('private/notes/{id}', [PrivateNoteController::class, 'show']);
    Route::put('private/notes/{id}', [PrivateNoteController::class, 'update']);
    Route::patch('private/notes/{id}', [PrivateNoteController::class, 'update']);
    Route::delete('private/notes/{id}', [PrivateNoteController::class, 'destroy']);

    Route::get('private/credentials', [CredentialController::class, 'index']);
    Route::post('private/credentials', [CredentialController::class, 'store']);
    Route::get('private/credentials/{id}', [CredentialController::class, 'show']);
    Route::put('private/credentials/{id}', [CredentialController::class, 'update']);
    Route::patch('private/credentials/{id}', [CredentialController::class, 'update']);
    Route::delete('private/credentials/{id}', [CredentialController::class, 'destroy']);
});
