<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use PDO;
use RuntimeException;
use Yasta\Application\Port\ShopCatalog;
use Yasta\Domain\Catalog\Cashier;
use Yasta\Domain\Catalog\Product;
use Yasta\Domain\Catalog\Shop;
use Yasta\Domain\Money\Centavos;

final readonly class PostgresShopRepository implements ShopCatalog
{
    public function __construct(private PDO $pdo) {}

    public function shop(): Shop
    {
        $row = Db::one($this->pdo, 'SELECT id, display_name FROM shop ORDER BY id LIMIT 1')
            ?? throw new RuntimeException('No shop is seeded.');

        return new Shop($row->string('id'), $row->string('display_name'));
    }

    public function activeCashiers(): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, 'SELECT id, name FROM cashier WHERE active ORDER BY name') as $r) {
            $out[] = self::cashier($r);
        }

        return $out;
    }

    public function activeProducts(): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, 'SELECT id, name, price_centavos FROM product WHERE active ORDER BY name') as $r) {
            $out[] = self::product($r);
        }

        return $out;
    }

    public function findActiveCashier(string $id): ?Cashier
    {
        if (!self::isUuid($id)) {
            return null;
        }
        $r = Db::one($this->pdo, 'SELECT id, name FROM cashier WHERE id = ? AND active', [$id]);

        return null === $r ? null : self::cashier($r);
    }

    public function findActiveProduct(string $id): ?Product
    {
        if (!self::isUuid($id)) {
            return null;
        }
        $r = Db::one($this->pdo, 'SELECT id, name, price_centavos FROM product WHERE id = ? AND active', [$id]);

        return null === $r ? null : self::product($r);
    }

    public function openBusinessDayId(): string
    {
        $id = Db::scalar($this->pdo, "SELECT id FROM business_day WHERE status = 'open' ORDER BY opened_at LIMIT 1");

        return is_string($id) ? $id : throw new RuntimeException('No open business day.');
    }

    public static function isUuid(string $value): bool
    {
        return 1 === preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value);
    }

    private static function cashier(Row $r): Cashier
    {
        return new Cashier($r->string('id'), $r->string('name'));
    }

    private static function product(Row $r): Product
    {
        return new Product($r->string('id'), $r->string('name'), Centavos::fromInt($r->int('price_centavos')));
    }
}
