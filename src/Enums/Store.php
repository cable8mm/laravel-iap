<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum Store: string
{
    case Apple = 'apple';
    case Google = 'google';
}
