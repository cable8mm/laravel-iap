<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Exceptions;

use Cable8mm\LaravelIap\Enums\ErrorCode;
use Illuminate\Http\JsonResponse;
use RuntimeException;

final class IapException extends RuntimeException
{
    public function __construct(public readonly ErrorCode $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return new JsonResponse([
            'code' => $this->errorCode->value,
            'message' => $this->getMessage(),
        ], $this->errorCode->httpStatus());
    }

    /**
     * These are expected outcomes of a request, so they are not logged as errors.
     */
    public function report(): bool
    {
        return true;
    }
}
