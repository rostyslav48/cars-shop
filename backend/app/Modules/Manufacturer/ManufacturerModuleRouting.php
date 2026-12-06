<?php

namespace App\Modules\Manufacturer;

use App\Modules\Manufacturer\Controllers\CreateManufacturerController;
use App\Modules\Manufacturer\Controllers\DeleteManufacturerController;
use App\Modules\Manufacturer\Controllers\ListManufacturerOptionsController;
use App\Modules\Manufacturer\Controllers\ListManufacturersController;
use App\Modules\Manufacturer\Controllers\ShowManufacturerController;
use App\Modules\Manufacturer\Controllers\UpdateManufacturerController;
use Illuminate\Support\Facades\Route;

class ManufacturerModuleRouting
{
    public static function register(): void
    {
        Route::prefix('manufacturers')->group(function (): void {
            Route::get('/', ListManufacturersController::class);
            Route::get('options', ListManufacturerOptionsController::class);
            Route::post('/', CreateManufacturerController::class);
            Route::get('{manufacturer}', ShowManufacturerController::class)->whereNumber('manufacturer');
            Route::put('{manufacturer}', UpdateManufacturerController::class)->whereNumber('manufacturer');
            Route::delete('{manufacturer}', DeleteManufacturerController::class)->whereNumber('manufacturer');
        });
    }
}
