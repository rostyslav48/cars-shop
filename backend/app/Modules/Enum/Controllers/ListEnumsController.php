<?php

namespace App\Modules\Enum\Controllers;

use App\Enums\CarColor;
use App\Enums\CarSize;
use App\Enums\EngineType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ListEnumsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'sizes' => $this->options(CarSize::cases()),
            'colors' => $this->options(CarColor::cases()),
            'engine_types' => $this->options(EngineType::cases()),
        ]);
    }

    /** @param  array<int, CarSize|CarColor|EngineType>  $cases */
    private function options(array $cases): array
    {
        return array_map(fn ($case) => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
