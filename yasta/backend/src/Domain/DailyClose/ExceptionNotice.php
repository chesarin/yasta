<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Confirmation\Reason;
use Yasta\Domain\Money\Centavos;

final readonly class ExceptionNotice
{
    public function __construct(public ?string $numRef, public Centavos $amount, public Reason $reason) {}

    public function message(): string
    {
        return ExceptionMessage::for($this->reason, $this->amount, $this->numRef);
    }
}
