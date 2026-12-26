<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap;

use Cable8mm\LaravelIap\Enums\ErrorCode;
use Cable8mm\LaravelIap\Enums\Store;
use Cable8mm\LaravelIap\Exceptions\IapException;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Validation\Rule;

final readonly class PurchaseSubmission
{
    public function __construct(
        private Factory $validator,
        private ProductCatalog $catalog,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws IapException
     */
    public function submit(array $input): never
    {
        $input = $this->validate($input);
        $store = Store::from($input['store']);

        if ($store === Store::Google && $this->catalog->typeOf($store, $input['product_id']) === null) {
            throw new IapException(ErrorCode::ProductNotDeclared, 'The product is not declared for this store.');
        }

        // No Store is connected yet, so no purchase can be confirmed.
        throw new IapException(ErrorCode::StoreUnavailable, 'The store is not available.');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function validate(array $input): array
    {
        $google = Rule::requiredIf(($input['store'] ?? null) === Store::Google->value);
        $apple = Rule::requiredIf(($input['store'] ?? null) === Store::Apple->value);

        $validator = $this->validator->make($input, [
            'store' => ['bail', 'required', 'string', Rule::enum(Store::class)],
            'product_id' => ['bail', $google, 'string'],
            'purchase_token' => ['bail', $google, 'string'],
            'signed_transaction' => ['bail', $apple, 'string', 'regex:/\A[\w-]+\.[\w-]+\.[\w-]+\z/'],
        ]);

        if ($validator->fails()) {
            throw new IapException(ErrorCode::InvalidRequest, $validator->errors()->first());
        }

        return $validator->validated();
    }
}
