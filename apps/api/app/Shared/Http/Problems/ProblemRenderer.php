<?php

declare(strict_types=1);

namespace App\Shared\Http\Problems;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Maps every exception to an RFC 9457 application/problem+json response with a
 * stable machine-readable `code` and the request id (see API-ARCHITECTURE §4).
 */
final class ProblemRenderer
{
    private const BASE_TYPE = 'https://api.ceylonrewards.lk/problems/';

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->render(static fn (Throwable $e, Request $request): JsonResponse => self::render($e, $request));
    }

    public static function render(Throwable $e, Request $request): JsonResponse
    {
        $extra = [];
        $headers = ['Content-Type' => 'application/problem+json'];

        if ($e instanceof ProblemException) {
            [$status, $code, $title, $detail] = [$e->status, $e->problemCode, $e->title, $e->getMessage()];
            $headers += $e->headers;
        } elseif ($e instanceof ValidationException) {
            [$status, $code, $title, $detail] = [422, 'validation_failed', 'Validation failed', 'One or more fields are invalid.'];
            $extra['errors'] = $e->errors();
        } elseif ($e instanceof AuthenticationException) {
            [$status, $code, $title, $detail] = [401, 'unauthenticated', 'Unauthenticated', 'Authentication is required.'];
        } elseif ($e instanceof AuthorizationException) {
            [$status, $code, $title, $detail] = [403, 'forbidden', 'Forbidden', 'You are not allowed to perform this action.'];
        } elseif ($e instanceof ModelNotFoundException) {
            // Missing and not-visible look identical: no existence leak.
            [$status, $code, $title, $detail] = [404, 'not_found', 'Not found', 'The requested resource was not found.'];
        } elseif ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$code, $title] = self::describe($status);
            // 5xx and 404 messages can name internals (routes, models); never echo them.
            $detail = ($status >= 500 || $status === 404) ? ($status === 404 ? 'The requested resource was not found.' : 'An unexpected error occurred.') : $title;
            $headers += $e->getHeaders();
        } else {
            [$status, $code, $title, $detail] = [500, 'server_error', 'Server error', 'An unexpected error occurred.'];
        }

        $body = [
            'success' => false,
            'type' => self::BASE_TYPE.str_replace('_', '-', $code),
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'code' => $code,
            'request_id' => $request->attributes->get('request_id'),
        ] + $extra;

        // Authentication / authorization / CSRF failures describe a caller's session: never cache them.
        if (in_array($status, [401, 403, 419], true)) {
            $headers += ['Cache-Control' => 'no-store, private'];
        }

        return new JsonResponse($body, $status, $headers);
    }

    /** @return array{0: string, 1: string} */
    private static function describe(int $status): array
    {
        return match ($status) {
            400 => ['bad_request', 'Bad request'],
            401 => ['unauthenticated', 'Unauthenticated'],
            403 => ['forbidden', 'Forbidden'],
            404 => ['not_found', 'Not found'],
            405 => ['method_not_allowed', 'Method not allowed'],
            409 => ['conflict', 'Conflict'],
            412 => ['precondition_failed', 'Precondition failed'],
            415 => ['unsupported_media_type', 'Unsupported media type'],
            419 => ['csrf_token_mismatch', 'CSRF token mismatch'],
            422 => ['validation_failed', 'Validation failed'],
            429 => ['rate_limited', 'Too many requests'],
            default => $status >= 500 ? ['server_error', 'Server error'] : ['bad_request', 'Bad request'],
        };
    }
}
