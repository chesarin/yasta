<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use Yasta\Domain\Confirmation\PaymentReport;

interface PaymentLedger
{
    /**
     * Applies one verified report atomically and idempotently.
     * Returns true when something was written, false for a duplicate webhook id or transaction id.
     */
    public function apply(PaymentReport $report): bool;
}
