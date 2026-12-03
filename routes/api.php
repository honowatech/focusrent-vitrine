<?php

use App\Http\Controllers\Api\FormulesModifieesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

// Webhook signé de l'application Focus Rent : les formules ont changé,
// on vide le cache de la vitrine (voir docs/INTEGRATION_APP.md, lot V3).
Route::post('/app/formules-modifiees', FormulesModifieesController::class)
    ->middleware('throttle:30,1')
    ->name('api.formules-modifiees');
