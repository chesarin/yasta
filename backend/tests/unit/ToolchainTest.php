<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Keeps `composer test` and `composer analyse` meaningful until real tests land. Remove with T006. */
final class ToolchainTest extends TestCase
{
    public function testPhpRuntimeIsConfigured(): void
    {
        self::assertSame('UTF-8', mb_internal_encoding());
    }
}
