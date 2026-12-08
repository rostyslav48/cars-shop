<?php

namespace App\Modules\Car;

use App\Modules\Car\Actions\CreateCarAction;
use App\Modules\Car\Actions\DeleteCarAction;
use App\Modules\Car\Actions\ListCarsAction;
use App\Modules\Car\Actions\ShowCarAction;
use App\Modules\Car\Actions\UpdateCarAction;
use Illuminate\Support\Facades\Route;

class CarModuleRouting
{
    public static function register(): void
    {
        Route::prefix('cars')->group(function (): void {
            Route::get('/', ListCarsAction::class);
            Route::post('/', CreateCarAction::class);
            Route::get('{car}', ShowCarAction::class)->whereNumber('car');
            Route::put('{car}', UpdateCarAction::class)->whereNumber('car');
            Route::delete('{car}', DeleteCarAction::class)->whereNumber('car');
        });
    }
}
