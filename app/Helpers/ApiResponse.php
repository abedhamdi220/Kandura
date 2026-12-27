<?php

if (!function_exists('api_success')) {
    function api_success($data = null, string $message = "Operation completed successfully", int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
}

if (!function_exists('api_error')) {
    function api_error(string $message = "Operation failed", int $code = 400, $error = null)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => $error,
        ], $code);
    }
}
if (!function_exists('api_exception_response')) {
    /**
     * Return a safe API response for an exception caught inside a controller.
     * Expected business-validation errors remain actionable; unexpected
     * exceptions are reported internally and never serialized to the client.
     */
    function api_exception_response(\Throwable $exception)
    {
        if ($exception instanceof \Illuminate\Validation\ValidationException) {
            return api_validation_error($exception->errors(), __('messages.validation_error'), 422);
        }

        if ($exception instanceof \App\Exceptions\InsufficientWalletBalanceException) {
            return api_validation_error(
                ['balance' => [__('messages.insufficient_balance')]],
                __('messages.validation_error'),
                422
            );
        }

        if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
            || $exception instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            return api_error('Resource not found', 404);
        }

        if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException
            || $exception instanceof \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
            return api_error('Forbidden', 403);
        }

        if ($exception instanceof \Illuminate\Auth\AuthenticationException) {
            return api_error('Unauthenticated', 401);
        }

        if ($exception instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
            return api_error('Method not allowed', 405);
        }

        if ($exception instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException) {
            return api_error('Too many requests', 429);
        }

        if ($exception instanceof \InvalidArgumentException) {
            return api_validation_error(
                ['amount' => [__('messages.validation_error')]],
                __('messages.validation_error'),
                422
            );
        }

        report($exception);
        return api_error(__('messages.error_msg'), 500);
    }
}

if (!function_exists('api_paginate')) {
    function api_paginate($resource, string $message = "Operation completed successfully", int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource->items(),
            'meta' => [
                'current_page' => $resource->currentPage(),
                'total' => $resource->total(),
                'per_page' => $resource->perPage(),
                'last_page' => $resource->lastPage(),
            ],
        ]);
    }
}

if (!function_exists('api_validation_error')) {
    function api_validation_error($errors, string $message = "Validation failed", int $code = 422)
    {
        $formattedErrors = [];

        if (is_array($errors)) {
            foreach ($errors as $field => $messages) {
                $formattedErrors[] = [
                    'field' => $field,
                    'error' => is_array($messages) ? ($messages[0] ?? "invalid value") : $messages,
                ];
            }
        } else {
            $formattedErrors[] = ['error' => $errors];
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $formattedErrors,
        ], $code);
    }
}
