<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Http\Controllers;

use Cable8mm\LaravelIap\Enums\ErrorCode;
use Cable8mm\LaravelIap\Exceptions\IapException;
use Cable8mm\LaravelIap\PurchaseSubmission;
use Illuminate\Http\Request;

final class SubmitPurchaseController
{
    public function __invoke(Request $request, PurchaseSubmission $submission): never
    {
        if ($request->user() === null) {
            throw new IapException(ErrorCode::Unauthenticated, 'Unauthenticated.');
        }

        $submission->submit($request->all());
    }
}
