<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\RuntimeException;

// ── Exception: ConnectionClosedException ─────────────────────────────
// A send on a connection that is closing or closed (code 1850).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application sends on a connection that is closing or closed; the
 * peer may have left at any moment, so a send can race the close.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Runtime failure, code WS_1850
 * (WsCode::NotOpen). Its private constructor fixes the code; each named
 * constructor states one rule. It implements ConnectionException, so a
 * catch of that name takes it with the other failures of its block.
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
 * use KaririCode\WebSocket\Core\Connection\WebSocketConnection;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Exception\ConnectionClosedException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * $connection = new WebSocketConnection('c1', '203.0.113.9:51234', new HandshakeRequest('/chat', []));
 * $connection->close();
 * try {
 *     $connection->send(Message::text('late'));
 * } catch (ConnectionClosedException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::NotOpen);
 * ```
 *
 * References: ADR-002; KaririCode Specification 4.8.1 §8.4; ADR-003,
 * ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ConnectionClosedException extends RuntimeException implements ConnectionException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::NotOpen, message: $message);
    }

    public static function cannotSend(): self
    {
        return new self('The connection is closing or closed; nothing more can be sent.');
    }
}
