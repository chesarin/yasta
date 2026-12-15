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
    public static function create(): SlimApp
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

        return $app;
    }
}
