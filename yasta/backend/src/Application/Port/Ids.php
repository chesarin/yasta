<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

interface Ids
{
    public function ticketId(): string;

    /** 7 digits. Uniqueness among payable attempts is checked by the caller. */
    public function numRef(): string;
}
