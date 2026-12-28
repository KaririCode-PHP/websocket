<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Contract;

use KaririCode\WebSocket\Core\Message\Message;

/**
 * What the application does with a connection: onOpen() after the
 * handshake, onMessage() for every whole message, onError() when the
 * client breaks the protocol or a handler throws, and onClose() exactly
 * once at the end, with the close code (1005 when the client sent none,
 * 1006 when the TCP connection dropped without a close) and reason.
 * onOpen() refuses a client by closing the connection or by throwing: any
 * exception from it goes to onError() and ends the connection, and no
 * message of that client reaches onMessage(). An exception from onMessage()
 * ends the connection only when its category says so (ADR-007).
 *
 * ARFA 1.3: P2 (the last stage of the read path). Spec V4.3.3: interface.
 *
 * Preconditions: the methods should return quickly: they run inside the
 * server's event loop, which serves every connection. onClose() keeps the
 * parameter names $connection, $code and $reason: the server passes them
 * by name.
 *
 * Thread-safety: called from the event loop only.
 *
 * Side effects: those of the application.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Contract\Connection;
 * use KaririCode\WebSocket\Contract\MessageHandler;
 * use KaririCode\WebSocket\Core\Connection\WebSocketConnection;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Core\Message\Message;
 *
 * $echo = new class implements MessageHandler {
 *     public function onOpen(Connection $connection): void {}
 *     public function onMessage(Connection $connection, Message $message): void
 *     {
 *         $connection->send($message);
 *     }
 *     public function onClose(Connection $connection, int $code, string $reason): void {}
 *     public function onError(Connection $connection, Throwable $error): void {}
 * };
 *
 * $connection = new WebSocketConnection('c1', '203.0.113.9:51234', new HandshakeRequest('/chat', []));
 * $echo->onMessage($connection, Message::text('order 42'));
 * assert($connection->takeOutput() === "\x81\x08order 42");
 * ```
 *
 * References: RFC 6455 §7.1.5, §7.1.6, §7.4.1; ADR-002, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-7.1.5
 *
 * @api
 */
interface MessageHandler
{
    public function onOpen(Connection $connection): void;

    public function onMessage(Connection $connection, Message $message): void;

    public function onClose(Connection $connection, int $code, string $reason): void;

    public function onError(Connection $connection, \Throwable $error): void;
}
