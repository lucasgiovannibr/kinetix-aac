<?php

use App\Http\Controllers\Api\AccountCreationController;
use App\Http\Controllers\Api\ClientLoginController;
use App\Http\Controllers\Api\CrashReportController;
use Illuminate\Support\Facades\Route;

// Web service de login do client Tibia (aponte o loginWebService do client para /api/login).
Route::post('/login', [ClientLoginController::class, 'handle'])->middleware('throttle:60,1,client-login')->name('api.client.login');

// Criação de conta e personagem pelo client (Services.createAccount no init.lua do OTClient).
Route::post('/accountcreation', [AccountCreationController::class, 'handle'])->middleware('throttle:180,1,client-account-creation')->name('api.client.account-creation');

// Relatório de erro do client depois de um fechamento inesperado (Services.crashReport no init.lua do OTClient).
Route::post('/crashreport', [CrashReportController::class, 'handle'])->middleware('throttle:10,60,client-crash-report')->name('api.client.crash-report');
