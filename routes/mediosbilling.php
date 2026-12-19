<?php

declare(strict_types=1);

use App\Http\Controllers\MediosBilling\UsageController;
use App\Http\Middleware\MediosBilling\VerifyUsageApiSignature;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MediosBilling usage API (ZanivaPost)
|--------------------------------------------------------------------------
|
| Loaded from routes/api.php, so it sits under /api and the api middleware
| group. Route names start with "mediosbilling." (not "api.") so the
| workspace API sweeps never treat it as a workspace-token route. Throttle
| runs before the signature check so key guessing is rate limited too.
|
*/

Route::prefix('billing/v1')
    ->middleware(['throttle:60,1', VerifyUsageApiSignature::class])
    ->group(function (): void {
        Route::get('/usage', [UsageController::class, 'index'])->name('mediosbilling.usage.index');
        Route::get('/usage/{workspace}', [UsageController::class, 'show'])->name('mediosbilling.usage.show');
    });
