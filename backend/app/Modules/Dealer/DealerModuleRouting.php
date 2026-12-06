<?php

namespace App\Modules\Dealer;

use App\Modules\Dealer\Controllers\CreateDealerController;
use App\Modules\Dealer\Controllers\DeleteDealerController;
use App\Modules\Dealer\Controllers\LinkDealerManufacturerController;
use App\Modules\Dealer\Controllers\ListDealerLocationsController;
use App\Modules\Dealer\Controllers\ListDealerOptionsController;
use App\Modules\Dealer\Controllers\ListDealersController;
use App\Modules\Dealer\Controllers\ShowDealerController;
use App\Modules\Dealer\Controllers\UnlinkDealerManufacturerController;
use App\Modules\Dealer\Controllers\UpdateDealerController;
use Illuminate\Support\Facades\Route;

class DealerModuleRouting
{
    public static function register(): void
    {
        Route::prefix('dealers')->group(function (): void {
            Route::get('/', ListDealersController::class);
            Route::get('locations', ListDealerLocationsController::class);
            Route::get('options', ListDealerOptionsController::class);
            Route::post('/', CreateDealerController::class);
            Route::get('{dealer}', ShowDealerController::class)->whereNumber('dealer');
            Route::put('{dealer}', UpdateDealerController::class)->whereNumber('dealer');
            Route::delete('{dealer}', DeleteDealerController::class)->whereNumber('dealer');
            Route::post('{dealer}/manufacturers', LinkDealerManufacturerController::class)->whereNumber('dealer');
            Route::delete('{dealer}/manufacturers/{manufacturer}', UnlinkDealerManufacturerController::class)
                ->whereNumber(['dealer', 'manufacturer']);
        });
    }
}
