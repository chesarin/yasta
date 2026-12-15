<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\ShopCatalog;
use Yasta\Domain\Catalog\Cashier;
use Yasta\Domain\Catalog\Product;
use Yasta\Domain\Catalog\Shop;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;

final readonly class GetShop
{
    public function __construct(private ShopCatalog $catalog) {}

    /** @return array{shop: Shop, cashiers: list<Cashier>, products: list<Product>} */
    public function __invoke(): array
    {
        $cashiers = $this->catalog->activeCashiers();
        $products = $this->catalog->activeProducts();
        if ([] === $cashiers || [] === $products) {
            throw new CounterException(CounterMessage::ShopNotReady);
        }

        return ['shop' => $this->catalog->shop(), 'cashiers' => $cashiers, 'products' => $products];
    }
}
