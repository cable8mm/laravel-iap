<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum ProductType: string
{
    case Consumable = 'consumable';
    case NonConsumable = 'non_consumable';
    case Subscription = 'subscription';
}
