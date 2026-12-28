<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

// ── Exception: InvalidMessageException ───────────────────────────────
// An outgoing message or frame of the wrong form (codes 1840–1845).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application builds an outgoing message or frame of the wrong form:
 * text that is not UTF-8, a close reason too long or not UTF-8, a close
 * code no endpoint may send, a control frame too large, or a control frame
 * given to the message assembler. The code that builds it fixes it
 * (E-076).
 *
 * Implemented by the final failures CloseReasonNotUtf8Exception (WS_1842),
 * CloseReasonTooLongException (WS_1841), ControlOpcodeInMessageException
 * (WS_1845), ControlPayloadTooLargeException (WS_1844),
 * TextNotUtf8Exception (WS_1840), UnsendableCloseCodeException (WS_1843).
 * Since 6.0.0 it is an interface: each failure is its own final class
 * (ADR-008), and a catch of this name keeps working.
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
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Exception\InvalidMessageException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     Message::text("caf\xE9");   // Latin-1 bytes, not UTF-8
 * } catch (InvalidMessageException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::TextNotUtf8);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidMessageException extends WebSocketException {}
