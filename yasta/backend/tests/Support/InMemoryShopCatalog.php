<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Yasta\Application\Port\ShopCatalog;
use Yasta\Domain\Catalog\Cashier;
use Yasta\Domain\Catalog\Product;
use Yasta\Domain\Catalog\Shop;
use Yasta\Domain\Money\Centavos;

final class InMemoryShopCatalog implements ShopCatalog
{
    public function shop(): Shop
    {
        return new Shop('shop-1', 'Café Norte');
    }

    public function activeCashiers(): array
    {
        return [new Cashier('ana', 'Ana')];
    }

    public function activeProducts(): array
    {
        return [
            new Product('americano', 'Americano', Centavos::fromInt(4500)),
            new Product('pan', 'Pan dulce', Centavos::fromInt(2500)),
            new Product('penny', 'Un centavo', Centavos::fromInt(1)),
        ];
    }

    public function findActiveCashier(string $id): ?Cashier
    {
        return 'ana' === $id ? new Cashier('ana', 'Ana') : null;
    }

    public function findActiveProduct(string $id): ?Product
    {
        foreach ($this->activeProducts() as $p) {
            if ($p->id === $id) {
                return $p;
            }
        }

        return null;
    }

    public function openBusinessDayId(): string
    {
        return 'day-1';
    }
}
