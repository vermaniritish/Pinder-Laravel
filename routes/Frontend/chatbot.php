<?php

use App\Http\Controllers\ChatbotController;
use Illuminate\Support\Facades\Route;

// Limits are defined in RouteServiceProvider
Route::prefix('chatbot')->middleware('throttle:chatbot')->group(function () {
	Route::get('/orders', [ChatbotController::class, 'orders'])->name('chatbot.orders');
	Route::post('/orders/code', [ChatbotController::class, 'sendCode'])->middleware('throttle:chatbot-code')->name('chatbot.sendCode');
	Route::post('/orders/verify', [ChatbotController::class, 'verifyCode'])->middleware('throttle:chatbot-verify')->name('chatbot.verifyCode');
	Route::get('/schools', [ChatbotController::class, 'schools'])->name('chatbot.schools');
	Route::get('/schools/{id}/uniforms', [ChatbotController::class, 'uniforms'])->where('id', '[0-9]+')->name('chatbot.uniforms');
	Route::get('/help', [ChatbotController::class, 'help'])->name('chatbot.help');
	Route::post('/help', [ChatbotController::class, 'ask'])->name('chatbot.ask');
	Route::post('/contact', [ChatbotController::class, 'contact'])->middleware('throttle:chatbot-contact')->name('chatbot.contact');
});
