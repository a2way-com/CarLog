<?php

use App\Http\Controllers\CarController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => ['status' => 'ok']);

Route::get('cars', [CarController::class, 'index']);
Route::post('cars', [CarController::class, 'store']);
Route::put('cars/{car}', [CarController::class, 'update']);

Route::get('entries', [EntryController::class, 'index']);
Route::post('entries', [EntryController::class, 'store']);
Route::put('entries/{entry}', [EntryController::class, 'update']);
Route::delete('entries/{entry}', [EntryController::class, 'destroy']);

Route::get('summary', SummaryController::class);

Route::get('settings', [SettingsController::class, 'show']);
Route::put('settings', [SettingsController::class, 'update']);
