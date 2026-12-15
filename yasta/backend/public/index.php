<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Yasta\Infrastructure\Env::load(__DIR__ . '/../.env');

Yasta\Infrastructure\Http\App::create(Yasta\Infrastructure\Http\Services::fromEnv())->run();
