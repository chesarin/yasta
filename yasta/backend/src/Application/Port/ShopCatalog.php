<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use Yasta\Domain\Catalog\Cashier;
use Yasta\Domain\Catalog\Product;
use Yasta\Domain\Catalog\Shop;

interface ShopCatalog
{
    public function shop(): Shop;

    /** @return list<Cashier> */
    public function activeCashiers(): array;

    /** @return list<Product> */
    public function activeProducts(): array;

    public function findActiveCashier(string $id): ?Cashier;

    public function findActiveProduct(string $id): ?Product;

    public function openBusinessDayId(): string;
}
