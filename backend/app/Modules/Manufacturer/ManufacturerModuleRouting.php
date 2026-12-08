<?php

namespace App\Modules\Manufacturer;

use App\Modules\Manufacturer\Actions\CreateManufacturerAction;
use App\Modules\Manufacturer\Actions\DeleteManufacturerAction;
use App\Modules\Manufacturer\Actions\ListManufacturerOptionsAction;
use App\Modules\Manufacturer\Actions\ListManufacturersAction;
use App\Modules\Manufacturer\Actions\ShowManufacturerAction;
use App\Modules\Manufacturer\Actions\UpdateManufacturerAction;
use Illuminate\Support\Facades\Route;

class ManufacturerModuleRouting
{
    public static function register(): void
    {
        Route::prefix('manufacturers')->group(function (): void {
            Route::get('/', ListManufacturersAction::class);
            Route::get('options', ListManufacturerOptionsAction::class);
            Route::post('/', CreateManufacturerAction::class);
            Route::get('{manufacturer}', ShowManufacturerAction::class)->whereNumber('manufacturer');
            Route::put('{manufacturer}', UpdateManufacturerAction::class)->whereNumber('manufacturer');
            Route::delete('{manufacturer}', DeleteManufacturerAction::class)->whereNumber('manufacturer');
        });
    }
}
