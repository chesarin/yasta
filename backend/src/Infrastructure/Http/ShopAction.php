<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yasta\Application\GetShop;

final readonly class ShopAction
{
    public function __construct(private GetShop $getShop) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = ($this->getShop)();

        return Json::respond($response, [
            'shop' => ['id' => $data['shop']->id, 'display_name' => $data['shop']->displayName],
            'cashiers' => array_map(static fn($c) => ['id' => $c->id, 'name' => $c->name], $data['cashiers']),
            'products' => array_map(static fn($p) => [
                'id' => $p->id, 'name' => $p->name, 'price_centavos' => $p->price->value(), 'price_display' => $p->price->display(),
            ], $data['products']),
        ]);
    }
}
