<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

// ── Exception: ConnectionException ───────────────────────────────────
// A connection or a server that cannot go on (codes 1850, 1851).
// ─────────────────────────────────────────────────────────────────────

/**
 * A send on a connection that is closing or closed, or a server that
 * cannot listen on its address.
 *
 * Implemented by the final failures BindFailedException (WS_1851),
 * ConnectionClosedException (WS_1850). Since 6.0.0 it is an interface:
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
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Exception\ConnectionException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * $connection = new WebSocketConnection('c1', '203.0.113.9:51234', new HandshakeRequest('/chat', []));
 * $connection->close();
 *
 * try {
 *     $connection->send(Message::text('price update'));
 * } catch (ConnectionException $e) {
 *     $refused = $e;   // the client is leaving: skip it and go on
 * }
 * assert(isset($refused) && $refused->errorCode === WsCode::NotOpen);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface ConnectionException extends WebSocketException {}
