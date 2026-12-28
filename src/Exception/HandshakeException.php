<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

// ── Exception: HandshakeException ────────────────────────────────────
// A handshake the server refuses (codes 1820–1831).
// ─────────────────────────────────────────────────────────────────────

/**
 * An opening handshake the server refuses: too large, a malformed request
 * line or header, another method or HTTP version, a missing Host, Upgrade
 * or Connection, another WebSocket version, a key of the wrong form, an
 * origin not allowed, a header sent twice. Each carries in $status the
 * HTTP status the server answers with.
 *
 * Implemented by the final failures DuplicateHeaderException (WS_1831),
 * HandshakeTooLargeException (WS_1820), InvalidKeyException (WS_1829),
 * MalformedHeaderException (WS_1824), MalformedRequestLineException
 * (WS_1821), MethodNotGetException (WS_1822),
 * MissingConnectionUpgradeException (WS_1827), MissingHostException
 * (WS_1825), MissingUpgradeException (WS_1826), OriginRejectedException
 * (WS_1830), UnsupportedHttpVersionException (WS_1823),
 * UnsupportedVersionException (WS_1828). Since 6.0.0 it is an interface:
 * each failure is its own final class (ADR-008), and a catch of this name
 * keeps working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Exception\HandshakeException;
 *
 * $negotiator = new HandshakeNegotiator();
 *
 * try {
 *     $negotiator->parseRequest("POST /chat HTTP/1.1\r\n\r\n");
 * } catch (HandshakeException $e) {
 *     $answer = HandshakeNegotiator::rejection($e->status);   // write it, then close the socket
 * }
 * assert(isset($answer) && str_starts_with($answer, 'HTTP/1.1 400 Bad Request'));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface HandshakeException extends WebSocketException
{
    /** The HTTP status the server answers the handshake with. */
    public int $status { get; }
}
