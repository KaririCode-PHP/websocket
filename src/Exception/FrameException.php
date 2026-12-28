<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: FrameException ────────────────────────────────────────
// A client frame that breaks RFC 6455 (codes 1800–1814).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client broke the framing rules of RFC 6455: a reserved opcode or bit,
 * an unmasked frame, a control frame that is long or fragmented, a length
 * that is not minimal or out of range, a frame or message above the
 * configured limit, a continuation without a message or a new message
 * inside one, text that is not UTF-8, or a Close frame whose payload, code
 * or reason is invalid. Each carries in $closeCode the close code RFC 6455
 * §7.4.1 asks the server to send.
 *
 * Implemented by the final failures ControlFrameTooLargeException
 * (WS_1803), FragmentedControlFrameException (WS_1804),
 * FrameTooLargeException (WS_1805), InterleavedDataFrameException
 * (WS_1810), InvalidCloseCodeException (WS_1813),
 * InvalidClosePayloadException (WS_1812), InvalidCloseReasonException
 * (WS_1814), InvalidUtf8Exception (WS_1811), LengthOutOfRangeException
 * (WS_1807), MessageTooLargeException (WS_1808), NonMinimalLengthException
 * (WS_1806), ReservedBitsException (WS_1801), ReservedOpcodeException
 * (WS_1800), UnexpectedContinuationException (WS_1809),
 * UnmaskedClientFrameException (WS_1802). Since 6.0.0 it is an interface:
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
 * use KaririCode\WebSocket\Core\Connection\WebSocketConnection;
 * use KaririCode\WebSocket\Core\Frame\FrameParser;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Exception\FrameException;
 *
 * $connection = new WebSocketConnection('c1', '203.0.113.9:51234', new HandshakeRequest('/chat', []));
 *
 * try {
 *     (new FrameParser())->parse("\x81\x05hello");   // a client frame that is not masked
 * } catch (FrameException $e) {
 *     $connection->close($e->closeCode);
 * }
 * assert($connection->takeOutput() === "\x88\x02\x03\xEA");   // Close 1002
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface FrameException extends WebSocketException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public CloseCode $closeCode { get; }
}
