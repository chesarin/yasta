<?php

declare(strict_types=1);

namespace Yasta\Application;

use RuntimeException;

final class DuplicateIdempotencyKey extends RuntimeException {}
