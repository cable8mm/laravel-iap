<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum Environment: string
{
    case Production = 'production';
    case Sandbox = 'sandbox';
}
