<?php

namespace App\Modules\Stock;

use App\Modules\Stock\Actions\BulkDeleteStockAction;
use App\Modules\Stock\Actions\CreateStockAction;
use App\Modules\Stock\Actions\DeleteStockAction;
use App\Modules\Stock\Actions\ListDealerStockAction;
use App\Modules\Stock\Actions\UpdateStockAction;
use Illuminate\Support\Facades\Route;

class StockModuleRouting
{
    public static function register(): void
    {
        Route::get('dealers/{dealer}/stock', ListDealerStockAction::class)->whereNumber('dealer');
        Route::post('dealers/{dealer}/stock', CreateStockAction::class)->whereNumber('dealer');

        Route::prefix('stock')->group(function (): void {
            Route::post('bulk-delete', BulkDeleteStockAction::class);
            Route::patch('{stock}', UpdateStockAction::class)->whereNumber('stock');
            Route::delete('{stock}', DeleteStockAction::class)->whereNumber('stock');
        });
    }
}
