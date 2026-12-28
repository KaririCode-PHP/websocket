<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: MalformedRequestLineException ─────────────────────────
// A handshake request line of the wrong form (code 1821).
// ─────────────────────────────────────────────────────────────────────

/**
 * The request line of a handshake is not "GET", an origin-form target and
 * "HTTP/1.1"; 400.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1821
 * (WsCode::MalformedRequestLine). Its private constructor fixes the code;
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
 * use KaririCode\WebSocket\Exception\MalformedRequestLineException;
 *
 * $negotiator = new HandshakeNegotiator();
 * try {
 *     $negotiator->parseRequest("GET HTTP/1.1\r\n\r\n");   // no target
 * } catch (MalformedRequestLineException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->status === 400);
 * ```
 *
 * References: RFC 6455 §4.2.1; ADR-005; KaririCode Specification 4.8.1
 * §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class MalformedRequestLineException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 400;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::MalformedRequestLine, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The request line must be "GET", an origin-form target and "HTTP/1.1".');
    }
}
