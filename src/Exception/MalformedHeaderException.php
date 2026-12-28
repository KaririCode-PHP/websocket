<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: MalformedHeaderException ──────────────────────────────
// A handshake header that breaks the grammar (code 1824).
// ─────────────────────────────────────────────────────────────────────

/**
 * A header field of a handshake breaks the HTTP grammar; 400. The field is
 * not repeated (E-047).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1824
 * (WsCode::MalformedHeader). Its private constructor fixes the code; each
 * named constructor states one rule. It implements HandshakeException, so
 * a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\WebSocket\Exception\MalformedHeaderException;
 *
 * $negotiator = new HandshakeNegotiator();
 * try {
 *     $negotiator->parseRequest("GET /chat HTTP/1.1\r\nHost example\r\n\r\n");
 * } catch (MalformedHeaderException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->status === 400);
 * ```
 *
 * References: RFC 6455 §4.2.1; RFC 9110 §5; ADR-005; KaririCode
 * Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class MalformedHeaderException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 400;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::MalformedHeader, message: $message);
    }

    public static function breaksGrammar(): self
    {
        return new self('A header field of the handshake breaks the HTTP grammar.');
    }
}
