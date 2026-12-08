<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiErrorResponse
{
    public static function from(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422),
            $e instanceof AuthenticationException => response()->json(['message' => 'Unauthenticated.'], 401),
            $e instanceof AuthorizationException => response()->json(['message' => 'This action is unauthorized.'], 403),
            $e instanceof ModelNotFoundException => response()->json(['message' => 'Resource not found.'], 404),
            $e instanceof HttpExceptionInterface => self::fromHttpException($e),
            default => response()->json(['message' => 'Server error.'], 500),
        };
    }

    private static function fromHttpException(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();

        $message = match (true) {
            $status === 401 => 'Unauthenticated.',
            $status === 403 => 'This action is unauthorized.',
            $status === 404 => 'Resource not found.',
            $status === 405 => 'Method not allowed.',
            $status === 419 => 'Session expired.',
            $status === 429 => 'Too many requests.',
            $status >= 500 => 'Server error.',
            default => 'Request failed.',
        };

        return response()->json(['message' => $message], $status, $e->getHeaders());
    }
}
