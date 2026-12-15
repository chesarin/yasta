<?php

declare(strict_types=1);

namespace Yasta\Application;

final readonly class BusinessDayInfo
{
    public function __construct(public string $id, public bool $isOpen) {}
}
