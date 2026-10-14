<?php

declare(strict_types=1);

namespace App\Api;

enum ErrorCode: string
{
    case ValidationFailed = 'validation_failed';
    case BadRequest = 'bad_request';
    case Unauthorized = 'unauthorized';
    case TokenExpired = 'token_expired';
    case InvalidCredentials = 'invalid_credentials';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case NotInSession = 'not_in_session';
    case MethodNotAllowed = 'method_not_allowed';
    case UsernameTaken = 'username_taken';
    case InternalError = 'internal_error';

    public function httpStatus(): int
    {
        return match ($this) {
            self::ValidationFailed => 422,
            self::BadRequest => 400,
            self::Unauthorized, self::TokenExpired, self::InvalidCredentials => 401,
            self::Forbidden => 403,
            self::NotFound, self::NotInSession => 404,
            self::MethodNotAllowed => 405,
            self::UsernameTaken => 409,
            self::InternalError => 500
        };
    }

    public static function fromHttpStatus(int $status): self
    {
        return match (true) {
            $status === 401 => self::Unauthorized,
            $status === 403 => self::Forbidden,
            $status === 404 => self::NotFound,
            $status === 405 => self::MethodNotAllowed,
            $status === 422 => self::ValidationFailed,
            $status >= 500 => self::InternalError,
            default => self::BadRequest
        };
    }
}
