<?php

declare(strict_types=1);

namespace Yasta\Tests\Contract;

use PHPUnit\Framework\TestCase;
use Yasta\Application\PaymentGatewayException;
use Yasta\Infrastructure\Pey\PeyCoDiClient;
use Yasta\Tests\Support\RecordingTransport;

final class PeyLookupTest extends TestCase
{
    private function client(int $status, string $body, ?RecordingTransport $t = null): PeyCoDiClient
    {
        return new PeyCoDiClient($t ?? new RecordingTransport($status, $body), 'https://api.pey.mx', 'key');
    }

    public function testReadsOnlyPaidCodiItemsWithExactAmounts(): void
    {
        $body = '{"items":['
            . '{"id":"t1","status":"PAID","paymentMethod":"CODI","currency":"MXN","amount":19.99,"amountBreakdown":{"fee":0,"tip":0},"applicationFee":0},'
            . '{"id":"t2","status":"PENDING","paymentMethod":"CODI","currency":"MXN","amount":19.99},'
            . '{"id":"t3","status":"PAID","paymentMethod":"CARD","currency":"MXN","amount":19.99},'
            . '{"id":"t4","status":"PAID","paymentMethod":"CODI","currency":"MXN","amount":0.10,"amountBreakdown":{"fee":1.5}}'
            . ']}';
        $t = new RecordingTransport(200, $body);
        $paid = $this->client(200, $body, $t)->paidTransactions('qr 1');

        self::assertCount(2, $paid);
        self::assertSame('t1', $paid[0]->id);
        self::assertSame(1999, $paid[0]->amount?->value());
        self::assertFalse($paid[0]->hasFeeOrTip);
        self::assertSame(10, $paid[1]->amount?->value());
        self::assertTrue($paid[1]->hasFeeOrTip);
        self::assertSame('GET', $t->requests[0]['method']);
        self::assertSame('https://api.pey.mx/transaction/codi/qr/qr%201', $t->requests[0]['url']);
        self::assertSame('Bearer key', $t->requests[0]['headers']['Authorization']);
    }

    public function testAnotherCurrencyIsReportedAsIs(): void
    {
        $paid = $this->client(200, '{"items":[{"id":"t1","status":"PAID","paymentMethod":"CODI","currency":"USD","amount":1}]}')->paidTransactions('q');
        self::assertSame('USD', $paid[0]->currency);
    }

    public function testNoItemsAndFailures(): void
    {
        self::assertSame([], $this->client(200, '{"items":[]}')->paidTransactions('q'));
        foreach ([404, 500, 503] as $status) {
            $failed = false;
            try {
                $this->client($status, '{}')->paidTransactions('q');
            } catch (PaymentGatewayException) {
                $failed = true;
            }
            self::assertTrue($failed, "HTTP {$status} must fail");
        }
        $this->expectException(PaymentGatewayException::class);
        $this->client(200, 'not json')->paidTransactions('q');
    }
}
