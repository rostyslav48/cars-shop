<?php

namespace App\Http;

use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base of every invokable endpoint. An action returns plain data; this turns it into the response:
 * nothing becomes 204, anything else JSON with `$status`.
 */
abstract class Action
{
    /** Status of a JSON response; a create action sets 201. */
    protected int $status = Response::HTTP_OK;

    /** Called by Laravel's controller dispatcher with the already resolved route parameters. */
    public function callAction(string $method, array $parameters): mixed
    {
        $result = $this->{$method}(...array_values($parameters));

        return match (true) {
            $result === null => response()->noContent(),
            $result instanceof Response, $result instanceof Responsable => $result,
            default => response()->json($result, $this->status),
        };
    }
}
