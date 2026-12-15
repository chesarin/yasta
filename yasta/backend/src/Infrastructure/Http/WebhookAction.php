<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yasta\Application\ProcessPeyWebhook;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Infrastructure\Pey\StandardWebhookVerifier;

final readonly class WebhookAction
{
    public function __construct(private StandardWebhookVerifier $verifier, private ProcessPeyWebhook $process) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $stream = $request->getBody();
        $stream->rewind();
        $raw = (string) $stream;
        $id = $request->getHeaderLine('webhook-id');

        if (!$this->verifier->verify($id, $request->getHeaderLine('webhook-timestamp'), $request->getHeaderLine('webhook-signature'), $raw)) {
            throw new CounterException(CounterMessage::InvalidSignature);
        }
        // The handler answers 200 only after the ledger transaction has committed.
        ($this->process)($id, $raw);

        return Json::respond($response, ['status' => 'ok']);
    }
}
