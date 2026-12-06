<?php

use App\Modules\Car\CarModuleRouting;
use App\Modules\Dealer\DealerModuleRouting;
use App\Modules\Enum\EnumModuleRouting;
use App\Modules\Manufacturer\ManufacturerModuleRouting;
use App\Modules\Stock\StockModuleRouting;

EnumModuleRouting::register();
ManufacturerModuleRouting::register();
CarModuleRouting::register();
DealerModuleRouting::register();
StockModuleRouting::register();
