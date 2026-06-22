<?php

use App\Http\Controllers\CopilotController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\DealDocumentController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::get('/units', [UnitController::class, 'index']);
Route::get('/units/{unitId}', [UnitController::class, 'show']);

Route::post('/deals', [DealController::class, 'store']);
Route::get('/deals/{id}', [DealController::class, 'show']);
Route::get('/deals/{id}/timeline', [DealController::class, 'timeline']);
Route::post('/deals/{id}/lock', [DealController::class, 'lock']);
Route::post('/deals/{id}/review-conditions', [DealController::class, 'reviewConditions']);
Route::post('/deals/{id}/payment-intent', [DealController::class, 'paymentIntent']);
Route::post('/deals/{id}/confirm-payment', [DealController::class, 'confirmPayment']);

Route::post('/deals/{id}/contract-draft', [DealDocumentController::class, 'contractDraft']);
Route::post('/deals/{id}/contract-final', [DealDocumentController::class, 'contractFinal']);
Route::post('/deals/{id}/receipt', [DealDocumentController::class, 'receipt']);

Route::get('/copilot/messages', [CopilotController::class, 'messages']);
Route::post('/copilot/message', [CopilotController::class, 'message']);
Route::post('/copilot/confirm', [CopilotController::class, 'confirm']);
