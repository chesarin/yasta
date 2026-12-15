<?php

declare(strict_types=1);

namespace Yasta\Domain;

use RuntimeException;

final class CounterException extends RuntimeException
{
    public function __construct(public readonly CounterMessage $error)
    {
        parent::__construct($error->value);
    }
}
