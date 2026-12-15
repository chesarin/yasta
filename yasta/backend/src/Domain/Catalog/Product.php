<?php

declare(strict_types=1);

namespace Yasta\Domain\Catalog;

use Yasta\Domain\Money\Centavos;

final readonly class Product
{
    public function __construct(public string $id, public string $name, public Centavos $price) {}
}
