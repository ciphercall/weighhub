<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Support\ApiErrorResponse;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class MobileJwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (JWTException $exception) {
            return ApiErrorResponse::make(401, 'A valid Bearer token is required.');
        }

        if (! $user || (int) $user->status !== 1 || (bool) $user->isBanned) {
            return ApiErrorResponse::make(403, 'This account is inactive or does not have API access.');
        }

        $request->setUserResolver(fn () => $user);

        $response = $next($request);
        if ($response->getStatusCode() < 400 || ! method_exists($response, 'getData')) {
            return $response;
        }

        $status = $response->getStatusCode();
        $payload = $response->getData(true);
        $message = is_array($payload) ? ($payload['message'] ?? null) : null;
        $errors = is_array($payload) && isset($payload['errors']) && is_array($payload['errors'])
            ? $payload['errors']
            : null;

        if ($status >= 500) {
            $message = 'A server error occurred while processing the request.';
            $errors = null;
        } elseif (! is_string($message) || trim($message) === '') {
            $message = self::defaultMessage($status);
        }

        return ApiErrorResponse::make($status, $message, $errors);
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'The request could not be processed. Check the submitted data.',
            401 => 'Authentication failed. Provide a valid Bearer token.',
            403 => 'You do not have permission to perform this action.',
            404 => 'The requested resource was not found.',
            405 => 'This HTTP method is not allowed for this endpoint.',
            413 => 'The uploaded file is too large.',
            422 => 'The submitted data is invalid.',
            429 => 'Too many requests. Please wait and try again.',
            default => 'The request could not be completed.',
        };
    }
}
