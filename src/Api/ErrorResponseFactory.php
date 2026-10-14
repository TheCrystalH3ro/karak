<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\JsonResponse;

final class ErrorResponseFactory
{
    public function create(ErrorCode $code, array $fields = [], ?string $message = null): JsonResponse
    {
        return $this->build($code->value, $code->httpStatus(), $fields, $message);
    }

    public function build(string $code, int $status, array $fields = [], ?string $message = null): JsonResponse
    {
        $error = ['code' => $code];

        if ($message !== null)
            $error['message'] = $message;

        if ($fields !== [])
            $error['fields'] = $fields;

        return new JsonResponse(['error' => $error], $status);
    }
}
