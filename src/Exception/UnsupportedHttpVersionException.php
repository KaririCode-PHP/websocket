<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: UnsupportedHttpVersionException ───────────────────────
// A handshake over another HTTP version (code 1823).
// ─────────────────────────────────────────────────────────────────────

/**
 * A handshake is not HTTP/1.1; 400.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1823
 * (WsCode::UnsupportedHttpVersion). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\WebSocket\Exception\UnsupportedHttpVersionException;
 *
 * $negotiator = new HandshakeNegotiator();
 * try {
 *     $negotiator->parseRequest("GET /chat HTTP/1.0\r\n\r\n");
 * } catch (UnsupportedHttpVersionException $e) {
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
final class UnsupportedHttpVersionException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 400;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::UnsupportedHttpVersion, message: $message);
    }

    public static function notHttp11(): self
    {
        return new self('The handshake must use HTTP/1.1.');
    }
}
