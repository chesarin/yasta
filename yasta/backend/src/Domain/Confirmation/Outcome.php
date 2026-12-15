<?php

declare(strict_types=1);

namespace Yasta\Domain\Confirmation;

enum Outcome: string
{
    case Applied = 'applied';
    case Exception = 'exception';
}
