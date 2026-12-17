<?php

declare(strict_types=1);

namespace App\Api;

use App\Game\Domain\RejectionReason;
use RuntimeException;

final class ApiException extends RuntimeException
{
    private function __construct(
        public readonly string $errorCode,
        public readonly int $status,
        public readonly array $fields = [],
        ?string $message = null
    )
    {
        parent::__construct($message ?? $errorCode);
    }

    public static function of(ErrorCode $code, array $fields = [], ?string $message = null): self
    {
        return new self($code->value, $code->httpStatus(), $fields, $message);
    }

    public static function rejected(RejectionReason $reason): self
    {
        return new self($reason->value, 409);
    }
}
