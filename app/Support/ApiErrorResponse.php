<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiErrorResponse
{
    public static function make(int $status, string $message, ?array $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'status' => $status,
            'message' => $message,
        ];

        if ($errors !== null && $errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
