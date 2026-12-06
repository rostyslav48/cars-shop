<?php

namespace App\Modules\Stock;

use App\Modules\Stock\Controllers\BulkDeleteStockController;
use App\Modules\Stock\Controllers\CreateStockController;
use App\Modules\Stock\Controllers\DeleteStockController;
use App\Modules\Stock\Controllers\ListDealerStockController;
use App\Modules\Stock\Controllers\UpdateStockController;
use Illuminate\Support\Facades\Route;

class StockModuleRouting
{
    public static function register(): void
    {
        Route::get('dealers/{dealer}/stock', ListDealerStockController::class)->whereNumber('dealer');
        Route::post('dealers/{dealer}/stock', CreateStockController::class)->whereNumber('dealer');

        Route::prefix('stock')->group(function (): void {
            Route::post('bulk-delete', BulkDeleteStockController::class);
            Route::patch('{stock}', UpdateStockController::class)->whereNumber('stock');
            Route::delete('{stock}', DeleteStockController::class)->whereNumber('stock');
        });
    }
}
