<?php

use App\Http\Controllers\AddressController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
Route::get('v1/site-status', fn (\App\Services\WebsiteAvailability $site) => response()->json(['data'=>$site->status()])->header('Cache-Control','no-store'));

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('addresses')->name('api.addresses.')->group(function () {
    Route::get('provinces', [AddressController::class, 'provinces'])->name('provinces');
    Route::get('provinces/{provinceCode}/communes', [AddressController::class, 'communes'])->name('communes');
});

Route::prefix('orders')->name('api.orders.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\OrderApiController::class, 'index'])->name('index');
    Route::get('/{id}', [\App\Http\Controllers\Api\OrderApiController::class, 'show'])->name('show');
});


require __DIR__.'/api-v1.php';
