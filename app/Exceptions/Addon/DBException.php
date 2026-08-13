<?php

namespace App\Exceptions\Addon;

use App\Exceptions\CustomBaseException;
use App\Exceptions\Enums\ExceptionCode;
use Illuminate\Database\QueryException;

class DBException extends CustomBaseException
{
    public static function throw(QueryException $queryException, array $extraParams = []): static
    {
        if (! app()->environment('production')) {
            $extraParams = [...$extraParams, ...['db_message' => $queryException->getMessage()]];
        }

        return static::new(
            exceptionCode: ExceptionCode::DatabaseException,
            extraParams: $extraParams
        );
    }
}
