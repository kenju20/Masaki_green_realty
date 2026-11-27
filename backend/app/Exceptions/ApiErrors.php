<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One shape for every API error (B17, DEC-119): { "message": "…" } in plain words, plus
 * "errors" per field for form checks (422) and "retry_after" seconds for 429. Messages our own
 * code gives (abort(404, 'Article not found.')) are kept; framework wording and internal
 * details never reach visitors, even with APP_DEBUG on. The full error still goes to the log.
 */
class ApiErrors
{
    /** Framework wording that is replaced by our own message. */
    private const FRAMEWORK = ['/^The route .* could not be found\.$/', '/^No query results for model/', '/^This action is unauthorized\.$/', '/^Unauthenticated\.$/', '/method is not supported/', '/^CSRF token mismatch\.$/', '/^Too Many Attempts\.$/', '/^Service Unavailable$/', '/^Server Error$/'];

    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null; // web pages keep Laravel's own error pages
        }
        if ($e instanceof ValidationException) {
            return null; // already { message, errors } with our field messages
        }

        [$status, $default] = match (true) {
            $e instanceof AuthenticationException => [401, 'unauthenticated'],
            $e instanceof AuthorizationException => [403, 'forbidden'],
            $e instanceof TokenMismatchException => [419, 'session_expired'],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), self::key($e->getStatusCode())],
            default => [500, 'server_error'],
        };
        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        $own = $status < 500 || $status === 503 ? trim($e->getMessage()) : '';
        foreach (self::FRAMEWORK as $pattern) {
            if ($own !== '' && preg_match($pattern, $own)) {
                $own = '';
            }
        }
        if ($e instanceof AuthorizationException && $e->getMessage() === 'This action is unauthorized.') {
            $own = '';
        }

        $body = ['message' => $own !== '' ? $own : __('api.'.$default)];
        if ($status === 429 && isset($headers['Retry-After'])) {
            $body['retry_after'] = (int) $headers['Retry-After'];
        }

        return response()->json($body, $status, $headers);
    }

    private static function key(int $status): string
    {
        return match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404, 410 => 'not_found',
            405 => 'method_not_allowed',
            413 => 'too_large',
            419 => 'session_expired',
            429 => 'too_many_requests',
            503 => 'maintenance',
            default => $status >= 500 ? 'server_error' : 'bad_request',
        };
    }
}
