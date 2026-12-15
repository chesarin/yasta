<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;

/** The validated shape of POST /api/tickets. Client prices are never read. */
final readonly class CreateTicketRequest
{
    private const CUSTOMER_KEY = '/customer|client|phone|tel[eé]fono|email|correo|clabe|account|cuenta|bank|banco|payer/i';

    /** @param list<array{productId: string, quantity: int}> $lines */
    private function __construct(public string $cashierId, public array $lines) {}

    /** @param array<mixed> $body */
    public static function fromArray(array $body): self
    {
        foreach (array_keys($body) as $key) {
            self::rejectCustomerKey((string) $key);
        }
        $rawLines = $body['lines'] ?? [];
        if (!is_array($rawLines) || [] === $rawLines) {
            throw new CounterException(CounterMessage::EmptyTicket);
        }
        $lines = [];
        foreach ($rawLines as $raw) {
            if (!is_array($raw) || !is_string($raw['product_id'] ?? null)) {
                throw new CounterException(CounterMessage::InvalidRequest);
            }
            foreach (array_keys($raw) as $key) {
                self::rejectCustomerKey((string) $key);
            }
            $lines[] = ['productId' => $raw['product_id'], 'quantity' => self::quantity($raw['quantity'] ?? null)];
        }
        $cashier = $body['cashier_id'] ?? null;
        if (!is_string($cashier) || '' === $cashier) {
            throw new CounterException(CounterMessage::InvalidRequest);
        }

        return new self($cashier, $lines);
    }

    /** @return array<string, int> quantity per product, same product merged */
    public function quantities(): array
    {
        $merged = [];
        foreach ($this->lines as $line) {
            $merged[$line['productId']] = ($merged[$line['productId']] ?? 0) + $line['quantity'];
        }

        return $merged;
    }

    private static function quantity(mixed $q): int
    {
        if (is_float($q) && floor($q) === $q) {
            $q = (int) $q;
        }
        if (!is_int($q)) {
            throw new CounterException(CounterMessage::InvalidQuantity);
        }
        if ($q < 1) {
            throw new CounterException(CounterMessage::EmptyTicket);
        }

        return $q;
    }

    private static function rejectCustomerKey(string $key): void
    {
        if (1 === preg_match(self::CUSTOMER_KEY, $key)) {
            throw new CounterException(CounterMessage::CustomerDataRejected);
        }
    }
}
