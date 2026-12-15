<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Yasta\Application\Port\Ids;

final class FakeIds implements Ids
{
    private int $n = 0;

    public function ticketId(): string
    {
        ++$this->n;

        return sprintf('00000000-0000-4000-8000-%012d', $this->n);
    }

    public function numRef(): string
    {
        return sprintf('%07d', 1000 + $this->n);
    }
}
