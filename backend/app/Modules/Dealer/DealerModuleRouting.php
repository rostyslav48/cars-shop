<?php

namespace App\Modules\Dealer;

use App\Modules\Dealer\Actions\CreateDealerAction;
use App\Modules\Dealer\Actions\DeleteDealerAction;
use App\Modules\Dealer\Actions\LinkDealerManufacturerAction;
use App\Modules\Dealer\Actions\ListDealerLocationsAction;
use App\Modules\Dealer\Actions\ListDealerOptionsAction;
use App\Modules\Dealer\Actions\ListDealersAction;
use App\Modules\Dealer\Actions\ShowDealerAction;
use App\Modules\Dealer\Actions\UnlinkDealerManufacturerAction;
use App\Modules\Dealer\Actions\UpdateDealerAction;
use Illuminate\Support\Facades\Route;

class DealerModuleRouting
{
    public static function register(): void
    {
        Route::prefix('dealers')->group(function (): void {
            Route::get('/', ListDealersAction::class);
            Route::get('locations', ListDealerLocationsAction::class);
            Route::get('options', ListDealerOptionsAction::class);
            Route::post('/', CreateDealerAction::class);
            Route::get('{dealer}', ShowDealerAction::class)->whereNumber('dealer');
            Route::put('{dealer}', UpdateDealerAction::class)->whereNumber('dealer');
            Route::delete('{dealer}', DeleteDealerAction::class)->whereNumber('dealer');
            Route::post('{dealer}/manufacturers', LinkDealerManufacturerAction::class)->whereNumber('dealer');
            Route::delete('{dealer}/manufacturers/{manufacturer}', UnlinkDealerManufacturerAction::class)
                ->whereNumber(['dealer', 'manufacturer']);
        });
    }
}
