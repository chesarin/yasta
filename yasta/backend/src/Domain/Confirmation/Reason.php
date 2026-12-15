<?php

declare(strict_types=1);

namespace Yasta\Domain\Confirmation;

enum Reason: string
{
    case UnknownTicket = 'unknown_ticket';
    case CancelledTicket = 'cancelled_ticket';
    case DayClosed = 'day_closed';
    case AmountMismatch = 'amount_mismatch';
    case FeeOrTip = 'fee_or_tip';
    case AlreadyConfirmed = 'already_confirmed';
}
