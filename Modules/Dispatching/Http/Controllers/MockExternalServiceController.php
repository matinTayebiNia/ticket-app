<?php

declare(strict_types=1);

namespace Modules\Dispatching\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stands in for the real external web service: randomly returns 200 or 500.
 * Token-guarded so it isn't an open relay — see CLAUDE.md §10. Lives inside
 * this module purely because it's what HttpMessageTransport calls in
 * development/tests; a real deployment would point at an actual third party.
 */
final class MockExternalServiceController
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(
            hash_equals((string) config('dispatching.mock_service_token'), (string) $request->header('X-Mock-Token')),
            403,
        );

        return random_int(0, 1) === 1
            ? response()->json(['status' => 'ok'], 200)
            : response()->json(['status' => 'error'], 500);
    }
}
