<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CsvImportController;
use App\Http\Controllers\Api\ImageUploadController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
 
// Product routes
Route::apiResource('products', ProductController::class);
Route::post('products/{product}/set-primary-image', [ProductController::class, 'setPrimaryImage']);
Route::get('products/{product}/images', [ProductController::class, 'images']);
Route::post('products/{product}/link-image', [ProductController::class, 'linkImage']);

// CSV Import routes
Route::prefix('csv')->group(function () {
    Route::post('import', [CsvImportController::class, 'import']);
    Route::post('validate', [CsvImportController::class, 'validateCsv']);
    Route::get('sample', [CsvImportController::class, 'sample']);
    Route::get('download-sample', [CsvImportController::class, 'downloadSample']);
});

// Image Upload routes
Route::prefix('images')->group(function () {
    Route::post('initialize', [ImageUploadController::class, 'initialize']);
    Route::post('upload-chunk', [ImageUploadController::class, 'uploadChunk']);
    Route::post('complete', [ImageUploadController::class, 'complete']);
    Route::get('status', [ImageUploadController::class, 'status']);
    Route::post('resume', [ImageUploadController::class, 'resume']);
    Route::delete('cancel', [ImageUploadController::class, 'cancel']);
    Route::post('validate', [ImageUploadController::class, 'validateImage']);
    Route::get('history', [ImageUploadController::class, 'history']);
    Route::delete('destroy', [ImageUploadController::class, 'destroy']);
});

// Legacy auth route (keeping for compatibility)
Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});
