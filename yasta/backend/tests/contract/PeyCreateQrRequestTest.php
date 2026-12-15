<?php

declare(strict_types=1);

namespace Yasta\Tests\Contract;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yasta\Application\PaymentGatewayException;
use Yasta\Domain\Money\Centavos;
use Yasta\Infrastructure\Pey\PeyCoDiClient;
use Yasta\Tests\Support\RecordingTransport;

final class PeyCreateQrRequestTest extends TestCase
{
    private const OK = '{"id":"35f8361d2b","qrString":"{\"x\":1}","qrImage":null}';

    public function testRequestMatchesContract(): void
    {
        $transport = new RecordingTransport(201, self::OK);
        $client = new PeyCoDiClient($transport, 'https://api.pey.mx', 'key-123');

        $qr = $client->createQr('ticket-1', Centavos::fromInt(9000), 'Café Norte 0001234', '0001234');

        self::assertCount(1, $transport->requests);
        $req = $transport->requests[0];
        self::assertSame('POST', $req['method']);
        self::assertSame('https://api.pey.mx/codi/qr', $req['url']);
        self::assertSame('Bearer key-123', $req['headers']['Authorization']);
        self::assertSame('application/json', $req['headers']['Content-Type']);

        $body = (string) $req['body'];
        self::assertStringContainsString('"amount":90.00', $body);
        $json = json_decode($body, true);
        self::assertIsArray($json);
        self::assertSame(600, $json['expiration']);
        self::assertFalse($json['generateImage']);
        self::assertSame('0001234', $json['numRef']);
        self::assertSame('Café Norte 0001234', $json['concept']);
        self::assertSame(['ticketId' => 'ticket-1'], $json['metadata']);
        self::assertArrayNotHasKey('bankAccountId', $json);

        self::assertSame('35f8361d2b', $qr->id);
        self::assertSame('{"x":1}', $qr->qrString);
    }

    /** @return iterable<string, array{int, string}> */
    public static function exactAmounts(): iterable
    {
        yield 'one centavo' => [1, '"amount":0.01'];
        yield 'float-unsafe' => [1999, '"amount":19.99'];
        yield 'whole pesos' => [4500, '"amount":45.00'];
        yield 'large' => [123456789, '"amount":1234567.89'];
    }

    #[DataProvider('exactAmounts')]
    public function testAmountIsAnExactTwoDecimalToken(int $centavos, string $expected): void
    {
        $transport = new RecordingTransport(201, self::OK);
        new PeyCoDiClient($transport, 'https://api.pey.mx', 'k')
            ->createQr('t', Centavos::fromInt($centavos), 'c', '0000001');

        self::assertStringContainsString($expected, (string) $transport->requests[0]['body']);
    }

    public function testZeroAmountIsNeverSent(): void
    {
        $transport = new RecordingTransport(201, self::OK);
        $this->expectException(\InvalidArgumentException::class);
        try {
            new PeyCoDiClient($transport, 'https://api.pey.mx', 'k')
                ->createQr('t', Centavos::fromInt(0), 'c', '0000001');
        } finally {
            self::assertSame([], $transport->requests);
        }
    }

    public function testConceptIsCutToFortyCharacters(): void
    {
        $transport = new RecordingTransport(201, self::OK);
        new PeyCoDiClient($transport, 'https://api.pey.mx', 'k')
            ->createQr('t', Centavos::fromInt(100), str_repeat('é', 60), '0000001');

        $json = json_decode((string) $transport->requests[0]['body'], true);
        self::assertIsArray($json);
        self::assertIsString($json['concept']);
        self::assertSame(40, mb_strlen($json['concept']));
    }

    /** @return iterable<string, array{int}> */
    public static function failures(): iterable
    {
        yield '400' => [400];
        yield '500' => [500];
        yield '503' => [503];
    }

    #[DataProvider('failures')]
    public function testPeyErrorsBecomeGatewayException(int $status): void
    {
        $client = new PeyCoDiClient(new RecordingTransport($status, '{"error":{"requestId":"r1"}}'), 'https://api.pey.mx', 'k');
        $this->expectException(PaymentGatewayException::class);
        $client->createQr('t', Centavos::fromInt(100), 'c', '0000001');
    }

    public function testMalformedSuccessBodyIsAGatewayException(): void
    {
        $client = new PeyCoDiClient(new RecordingTransport(201, '{"nope":1}'), 'https://api.pey.mx', 'k');
        $this->expectException(PaymentGatewayException::class);
        $client->createQr('t', Centavos::fromInt(100), 'c', '0000001');
    }
}
