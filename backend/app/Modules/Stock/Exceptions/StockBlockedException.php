<?php

namespace App\Modules\Stock\Exceptions;

use App\Models\Stock;
use App\Modules\Stock\Resources\BlockingDealerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use RuntimeException;

/** A delete or unlink refused because stock rows still reference the thing. Renders the grouped 409 body. */
class StockBlockedException extends RuntimeException
{
    /** @param Collection<int, Stock> $stock blocking rows with `car` and `dealer` loaded */
    public function __construct(string $message, private readonly Collection $stock)
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        $groups = $this->stock
            ->sort(fn ($a, $b) => [$a->dealer->name, $a->dealer_id, $a->id] <=> [$b->dealer->name, $b->dealer_id, $b->id])
            ->groupBy('dealer_id')
            ->map(fn (Collection $rows) => (new BlockingDealerResource($rows))->resolve($request))
            ->values();

        return response()->json([
            'message' => $this->getMessage(),
            'blocking' => $groups,
        ], 409);
    }
}
