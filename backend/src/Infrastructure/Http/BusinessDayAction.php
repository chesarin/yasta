<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yasta\Application\CloseBusinessDay;
use Yasta\Application\DaySnapshot;
use Yasta\Application\PreviewBusinessDay;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;

final readonly class BusinessDayAction
{
    public function __construct(private PreviewBusinessDay $preview, private CloseBusinessDay $close) {}

    public function current(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return Json::respond($response, self::present($this->preview->open()));
    }

    public function close(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = $request->getParsedBody();
        $id = is_array($body) ? ($body['business_day_id'] ?? null) : null;
        if (!is_string($id) || '' === $id) {
            throw new CounterException(CounterMessage::InvalidRequest);
        }

        return Json::respond($response, self::present(($this->close)($id)));
    }

    /** @param array{id: string} $args */
    public function stored(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return Json::respond($response, self::present($this->preview->stored($args['id'])));
    }

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $limit = $request->getQueryParams()['limit'] ?? 30;
        $days = $this->preview->closedDays(is_numeric($limit) ? (int) $limit : 30);

        return Json::respond($response, ['days' => array_map(static fn($d) => [
            'business_day_id' => $d->businessDayId,
            'closed_at' => $d->closedAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'collected_centavos' => $d->collected->value(),
            'collected_display' => $d->collected->display(),
            'missing_centavos' => $d->missing->value(),
            'missing_display' => $d->missing->display(),
        ], $days)]);
    }

    /** @return array<string, mixed> */
    public static function present(DaySnapshot $s): array
    {
        $f = $s->figures;

        return [
            'business_day_id' => $s->businessDayId,
            'status' => $s->closed ? 'closed' : 'open',
            'collected_count' => $f->collectedCount,
            'collected_centavos' => $f->collected->value(),
            'collected_display' => $f->collected->display(),
            'missing_count' => $f->missingCount,
            'missing_centavos' => $f->missing->value(),
            'missing_display' => $f->missing->display(),
            'balanced' => $f->balanced,
            'cashiers' => array_map(static fn($c) => [
                'cashier_name' => $c->cashierName,
                'collected_count' => $c->collectedCount,
                'collected_centavos' => $c->collected->value(),
                'missing_count' => $c->missingCount,
                'missing_centavos' => $c->missing->value(),
            ], $f->cashiers),
            'exceptions' => array_map(static fn($e) => [
                'num_ref' => $e->numRef,
                'amount_centavos' => $e->amount->value(),
                'amount_display' => $e->amount->display(),
                'reason' => $e->reason->value,
                'message' => $e->message(),
            ], $s->exceptions),
        ];
    }
}
