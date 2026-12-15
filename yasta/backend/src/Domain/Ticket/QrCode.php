<?php

declare(strict_types=1);

namespace Yasta\Domain\Ticket;

/** A CoDi QR as issued by the provider. */
final readonly class QrCode
{
    public function __construct(public string $id, public string $qrString) {}
}
