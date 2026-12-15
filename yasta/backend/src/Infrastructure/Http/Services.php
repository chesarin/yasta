<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use PDO;
use Yasta\Application\CancelTicket;
use Yasta\Application\CloseBusinessDay;
use Yasta\Application\CreateTicket;
use Yasta\Application\GetShop;
use Yasta\Application\GetTicket;
use Yasta\Application\IssuePaymentCode;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Application\PreviewBusinessDay;
use Yasta\Application\ProcessPeyWebhook;
use Yasta\Application\RefreshPayment;
use Yasta\Domain\Clock;
use Yasta\Domain\SystemClock;
use Yasta\Infrastructure\Persistence\Connection;
use Yasta\Infrastructure\Persistence\PostgresBusinessDayRepository;
use Yasta\Infrastructure\Persistence\PostgresPaymentLedger;
use Yasta\Infrastructure\Persistence\PostgresShopRepository;
use Yasta\Infrastructure\Persistence\PostgresTicketRepository;
use Yasta\Infrastructure\Pey\CurlTransport;
use Yasta\Infrastructure\Pey\PeyCoDiClient;
use Yasta\Infrastructure\Pey\StandardWebhookVerifier;
use Yasta\Infrastructure\RandomIds;

final readonly class Services
{
    public function __construct(
        public ShopAction $shop,
        public TicketAction $tickets,
        public WebhookAction $webhook,
        public BusinessDayAction $businessDays,
    ) {}

    public static function build(PDO $pdo, PaymentGateway $gateway, Clock $clock, string $webhookSecret): self
    {
        $catalog = new PostgresShopRepository($pdo);
        $tickets = new PostgresTicketRepository($pdo);
        $ledger = new PostgresPaymentLedger($pdo, $tickets);
        $ids = new RandomIds();
        $days = new PostgresBusinessDayRepository($pdo);
        $preview = new PreviewBusinessDay($days);

        return new self(
            new ShopAction(new GetShop($catalog)),
            new TicketAction(
                new CreateTicket($catalog, $tickets, $gateway, $ids, $clock),
                new GetTicket($tickets),
                new CancelTicket($tickets, $clock),
                new IssuePaymentCode($catalog, $tickets, $gateway, $ids, $clock),
                new RefreshPayment($tickets, $gateway, $ledger, $clock),
            ),
            new WebhookAction(
                new StandardWebhookVerifier($webhookSecret, $clock),
                new ProcessPeyWebhook($ledger, $clock),
            ),
            new BusinessDayAction($preview, new CloseBusinessDay($days, $preview, $clock)),
        );
    }

    public static function fromEnv(): self
    {
        $gateway = new PeyCoDiClient(new CurlTransport(), (string) getenv('PEY_BASE_URL') ?: 'https://api.pey.mx', (string) getenv('PEY_API_KEY'));

        return self::build(Connection::fromEnv(), $gateway, new SystemClock(), (string) getenv('PEY_WEBHOOK_SECRET'));
    }
}
