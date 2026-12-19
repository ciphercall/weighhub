<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use App\Support\ApiErrorResponse;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (Throwable $exception, $request) {
            if ($request->is('api/v1/*')) {
                return $this->handleMobileApiException($exception);
            }

            // Check if the request expects JSON (API request)
            if ($request->expectsJson()) {
                return $this->handleApiException($exception);
            }
        });
    }

    private function handleMobileApiException(Throwable $exception): JsonResponse
    {
        if ($exception instanceof ValidationException) {
            return ApiErrorResponse::make(
                422,
                'Please check the submitted fields.',
                $exception->errors()
            );
        }

        if ($exception instanceof AuthenticationException) {
            return ApiErrorResponse::make(401, 'Authentication is required. Provide a valid Bearer token.');
        }

        if ($exception instanceof AuthorizationException) {
            return ApiErrorResponse::make(403, 'You do not have permission to perform this action.');
        }

        if ($exception instanceof ModelNotFoundException) {
            return ApiErrorResponse::make(404, 'The requested record was not found. Check the database ID.');
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();

            return ApiErrorResponse::make($status, match ($status) {
                400 => 'The request could not be processed. Check the submitted data.',
                401 => 'Authentication failed. Provide a valid Bearer token.',
                403 => 'You do not have permission to perform this action.',
                404 => 'The requested API route or record was not found.',
                405 => 'This HTTP method is not allowed for this endpoint.',
                413 => 'The uploaded file is too large.',
                422 => 'The submitted data is invalid.',
                429 => 'Too many requests. Please wait and try again.',
                default => $status >= 500
                    ? 'A server error occurred while processing the request.'
                    : ($exception->getMessage() ?: 'The request could not be completed.'),
            });
        }

        if ($exception instanceof HttpResponseException) {
            $status = $exception->getResponse()->getStatusCode();

            return ApiErrorResponse::make(
                $status,
                $status >= 500 ? 'A server error occurred while processing the request.' : 'The request could not be completed.'
            );
        }

        return ApiErrorResponse::make(500, 'A server error occurred while processing the request.');
    }

    /**
     * Handle API-specific exception and return JSON response.
     *
     * @param \Throwable $exception
     * @return JsonResponse
     */
    private function handleApiException(Throwable $exception): JsonResponse
    {
        $status = $this->getStatusCode($exception);
        $message = $exception->getMessage();

        // Structure the JSON response
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'code' => $status,
        ], $status);
    }

    /**
     * Get the status code based on the exception type.
     *
     * @param \Throwable $exception
     * @return int
     */
    private function getStatusCode(Throwable $exception): int
    {
        // Default to 500 if the exception doesn't have a specific status code
        return $exception instanceof HttpResponseException
            ? $exception->getStatusCode()
            : ($this->isHttpException($exception)
                ? $exception->getStatusCode()
                : 500);
    }
}
