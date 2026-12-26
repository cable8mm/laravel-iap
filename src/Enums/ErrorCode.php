<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum ErrorCode: string
{
    case Unauthenticated = 'unauthenticated';
    case InvalidRequest = 'invalid_request';
    case ProductNotDeclared = 'product_not_declared';
    case StoreUnavailable = 'store_unavailable';

    public function httpStatus(): int
    {
        return match ($this) {
            self::Unauthenticated => 401,
            self::InvalidRequest, self::ProductNotDeclared => 422,
            self::StoreUnavailable => 503,
        };
    }
}
