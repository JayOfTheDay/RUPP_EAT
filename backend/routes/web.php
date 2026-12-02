<?php

use App\Http\Controllers\PayPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Card checkout pages opened in the phone's browser (signed links from the API, valid 30 minutes).
Route::middleware('signed')->group(function () {
    Route::get('pay/{payment}/checkout', [PayPageController::class, 'checkout'])->name('pay.checkout');
    Route::post('pay/{payment}/test/{result}', [PayPageController::class, 'test'])->whereIn('result', ['paid', 'failed'])->name('pay.test');
    Route::get('pay/{payment}/done', [PayPageController::class, 'done'])->name('pay.done');
});
