<?php

declare(strict_types=1);

namespace Yasta\Application;

use RuntimeException;

/** The provider could not do what we asked. Never shown to the cashier. */
final class PaymentGatewayException extends RuntimeException {}
