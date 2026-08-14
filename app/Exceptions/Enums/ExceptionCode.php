<?php

namespace App\Exceptions\Enums;

use Symfony\Component\HttpFoundation\Response as ResponseAlias;

enum ExceptionCode: int
{
    // rare status codes
    case MethodNotAllowedHttpException = 10001;
    case ValidationException = 10002;
    case GenericTooManyRequestsException = 10003;

    // 401
    case AuthenticationException = 1;
    case GenericUnauthorizedException = 2;

    // 404
    case GenericNotFoundException = 1000;
    case ModelNotFoundException = 1001;

    // 500
    case DatabaseException = 2000;
    case ExternalApiException = 2001;
    case GenericInternalServerError = 2003;

    // 400
    case GenericBadRequestException = 3000;
    case HttpException = 3001;

    // 403
    case GenericForbiddenException = 4000;

    public function getDescription(): string
    {
        $key = "exceptions.$this->value.description";
        $translation = __($key);

        if ($translation === $key) {
            return __('exceptions.default.description');
        }

        return $translation;
    }

    public function getMessage(): string
    {
        $key = "exceptions.$this->value.message";
        $translation = __($key);

        if ($translation === $key) {
            return __('exceptions.default.message');
        }

        return $translation;
    }

    public function getTitle(int $statusCode): string
    {
        $key = "http-statuses.$statusCode";
        $translation = __($key);

        if ($translation === $key) {
            return __('exceptions.default.title');
        }

        return $translation;
    }

    public function getCodeStatus(): int
    {
        $value = $this->value;

        return match (true) {
            $value === self::GenericTooManyRequestsException->value => ResponseAlias::HTTP_TOO_MANY_REQUESTS,
            $value === self::ValidationException->value => ResponseAlias::HTTP_UNPROCESSABLE_ENTITY,
            $value === self::MethodNotAllowedHttpException->value => ResponseAlias::HTTP_METHOD_NOT_ALLOWED,
            $value >= 4000 => ResponseAlias::HTTP_FORBIDDEN,
            $value >= 3000 => ResponseAlias::HTTP_BAD_REQUEST,
            $value >= 2000 => ResponseAlias::HTTP_INTERNAL_SERVER_ERROR,
            $value >= 1000 => ResponseAlias::HTTP_NOT_FOUND,
            $value >= 1 => ResponseAlias::HTTP_UNAUTHORIZED
        };
    }
}
