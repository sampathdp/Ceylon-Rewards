<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every JSON body that carries `data` the `success` flag, first in the
 * object: `{"success": true, "data": ...}`. Resources, paginators and hand-built
 * responses all go through here, so controllers never repeat the envelope.
 *
 * Errors are produced by ProblemRenderer, which sets `success: false` itself.
 * Bodies without `data` (204, problem+json) are left untouched.
 */
final class WrapSuccessEnvelope
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse || $response->headers->get('Content-Type') === 'application/problem+json') {
            return $response;
        }

        $body = $response->getData(true);

        if (is_array($body) && array_key_exists('data', $body) && ! array_key_exists('success', $body)) {
            $response->setData(['success' => $response->isSuccessful()] + $body);
        }

        return $response;
    }
}
