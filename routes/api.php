<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\MessageController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('workspaces', WorkspaceController::class);
    Route::post('workspaces/{workspace}/users', [WorkspaceController::class, 'addUser']);

    Route::apiResource('teams', TeamController::class);
    Route::post('teams/{team}/users', [TeamController::class, 'addUser']);

    Route::apiResource('channels', ChannelController::class);
    Route::post('channels/{channel}/users', [ChannelController::class, 'addUser']);

    Route::get('channels/{channel}/messages', [MessageController::class, 'index']);
    Route::post('messages', [MessageController::class, 'store']);
});
