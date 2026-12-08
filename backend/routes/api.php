<?php

use App\Modules\Car\CarModuleRouting;
use App\Modules\Dealer\DealerModuleRouting;
use App\Modules\Manufacturer\ManufacturerModuleRouting;
use App\Modules\Stock\StockModuleRouting;

ManufacturerModuleRouting::register();
CarModuleRouting::register();
DealerModuleRouting::register();
StockModuleRouting::register();
