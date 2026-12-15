<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App as SlimApp;
use Slim\Factory\AppFactory;

final class App
{
    /** @return SlimApp<\Psr\Container\ContainerInterface|null> */
    public static function create(?Services $services = null): SlimApp
    {
        $app = AppFactory::create();
        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();

        $errors = $app->addErrorMiddleware(false, false, false);
        $errors->setDefaultErrorHandler(new ErrorMapper($app->getResponseFactory()));

        $app->get('/health', static function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
            $response->getBody()->write('{"status":"ok"}');

            return $response->withHeader('Content-Type', 'application/json');
        });

        if (null !== $services) {
            $app->get('/api/shop', $services->shop);
            $app->post('/api/tickets', [$services->tickets, 'create']);
            $app->get('/api/tickets/{id}', [$services->tickets, 'show']);
            $app->post('/api/tickets/{id}/cancel', [$services->tickets, 'cancel']);
            $app->post('/api/tickets/{id}/payment-code', [$services->tickets, 'paymentCode']);
            $app->post('/api/tickets/{id}/refresh-payment', [$services->tickets, 'refreshPayment']);
            $app->post('/webhooks/pey', $services->webhook);
            $app->get('/api/business-day', [$services->businessDays, 'current']);
            $app->post('/api/business-day/close', [$services->businessDays, 'close']);
            $app->get('/api/business-days', [$services->businessDays, 'list']);
            $app->get('/api/business-days/{id}/close', [$services->businessDays, 'stored']);
        }

        return $app;
    }
}
