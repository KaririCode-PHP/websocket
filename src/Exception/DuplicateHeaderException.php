<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: DuplicateHeaderException ──────────────────────────────
// A single-valued handshake header sent twice (code 1831).
// ─────────────────────────────────────────────────────────────────────

/**
 * A header the handshake takes once, such as Sec-WebSocket-Key, appears
 * twice; 400. The header is one of the names the server checks, quoted.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1831
 * (WsCode::DuplicateHeader). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Exception\DuplicateHeaderException;
 *
 * $negotiator = new HandshakeNegotiator();
 * $head = "GET /chat HTTP/1.1\r\nSec-WebSocket-Key: one\r\nSec-WebSocket-Key: two\r\n\r\n";
 * try {
 *     $negotiator->parseRequest($head);
 * } catch (DuplicateHeaderException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->header === 'sec-websocket-key' && $refused->status === 400);
 * ```
 *
 * References: RFC 6455 §4.2.1, §11.3; ADR-005; KaririCode Specification
 * 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class DuplicateHeaderException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 400;

    /** The header, by its lower-case name. */
    public private(set) string $header = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::DuplicateHeader, message: $message);
    }

    public static function listedTwice(string $header): self
    {
        $failure = new self('The header ' . self::quote($header) . ' may appear only once.');
        $failure->header = $header;

        return $failure;
    }
}
