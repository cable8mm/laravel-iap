<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap;

use Cable8mm\LaravelIap\Models\Purchase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final readonly class PurchaseReader
{
    /**
     * Returns every Purchase of the Customer, newest first.
     *
     * @return Collection<int, Purchase>
     */
    public function purchasesOf(Model $customer): Collection
    {
        return Purchase::query()
            ->whereMorphedTo('customer', $customer)
            ->orderByDesc('purchased_at')
            ->orderByDesc('id')
            ->get();
    }
}
