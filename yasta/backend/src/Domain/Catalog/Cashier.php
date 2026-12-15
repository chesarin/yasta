<?php

declare(strict_types=1);

namespace Yasta\Domain\Catalog;

final readonly class Cashier
{
    public function __construct(public string $id, public string $name) {}
}
