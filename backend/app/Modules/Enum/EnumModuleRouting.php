<?php

namespace App\Modules\Enum;

use App\Modules\Enum\Controllers\ListEnumsController;
use Illuminate\Support\Facades\Route;

class EnumModuleRouting
{
    public static function register(): void
    {
        Route::get('enums', ListEnumsController::class);
    }
}
