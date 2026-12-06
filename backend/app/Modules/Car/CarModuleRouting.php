<?php

namespace App\Modules\Car;

use App\Modules\Car\Controllers\CreateCarController;
use App\Modules\Car\Controllers\DeleteCarController;
use App\Modules\Car\Controllers\ListCarsController;
use App\Modules\Car\Controllers\ShowCarController;
use App\Modules\Car\Controllers\UpdateCarController;
use Illuminate\Support\Facades\Route;

class CarModuleRouting
{
    public static function register(): void
    {
        Route::prefix('cars')->group(function (): void {
            Route::get('/', ListCarsController::class);
            Route::post('/', CreateCarController::class);
            Route::get('{car}', ShowCarController::class)->whereNumber('car');
            Route::put('{car}', UpdateCarController::class)->whereNumber('car');
            Route::delete('{car}', DeleteCarController::class)->whereNumber('car');
        });
    }
}
