<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Http\Problems\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The API speaks JSON only; make that true regardless of the client's Accept header. */
final class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        // A JSON body that does not parse is the client's mistake: say so, instead of silently treating it as empty.
        $body = $request->getContent();
        if ($body !== '' && $request->isJson() && ! json_validate($body)) {
            throw new ProblemException(400, 'malformed_json', 'Malformed JSON', 'The request body is not valid JSON.');
        }

        return $next($request);
    }
}
