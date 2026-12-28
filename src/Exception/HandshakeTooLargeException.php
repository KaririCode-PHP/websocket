<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: HandshakeTooLargeException ────────────────────────────
// A handshake head above the limit (code 1820).
// ─────────────────────────────────────────────────────────────────────

/**
 * The request head of a handshake exceeds the configured limit; the server
 * answers 431.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1820
 * (WsCode::HandshakeTooLarge). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * HandshakeException, so a catch of that name takes it with the other
 * failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value a client supplied (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Exception\HandshakeTooLargeException;
 *
 * $negotiator = new HandshakeNegotiator();
 * try {
 *     $negotiator->head(str_repeat('a', 9000));   // past the 8 KiB default
 * } catch (HandshakeTooLargeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->status === 431);
 * ```
 *
 * References: RFC 6455 §4.2.1; RFC 6585 §5; ADR-005; KaririCode
 * Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class HandshakeTooLargeException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 431;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::HandshakeTooLarge, message: $message);
    }

    public static function aboveLimit(): self
    {
        return new self('The handshake request head exceeds the configured limit.');
    }
}
