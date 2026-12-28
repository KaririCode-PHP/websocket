<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Server;

use KaririCode\WebSocket\Contract\MessageHandler;
use KaririCode\WebSocket\Core\Connection\ConnectionPool;
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;

/**
 * What every session of one server shares: the application's handler, the
 * handshake rules, the pool of open connections and the options. The
 * server builds it once and hands it to each session it accepts.
 *
 * ARFA 1.3: P1 (immutable references). Spec V4.3.3: final readonly Value
 * Object; the pool it refers to is the server's mutable registry.
 *
 * Preconditions: none.
 *
 * Thread-safety: the references never change; the pool belongs to the
 * event loop.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Contract\Connection;
 * use KaririCode\WebSocket\Contract\MessageHandler;
 * use KaririCode\WebSocket\Core\Connection\ConnectionPool;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Core\Server\ServerContext;
 * use KaririCode\WebSocket\Core\Server\ServerOptions;
 * use KaririCode\WebSocket\Core\Server\Session;
 *
 * $handler = new class implements MessageHandler {
 *     public function onOpen(Connection $connection): void
 *     {
 *         $connection->send(Message::text('welcome'));
 *     }
 *     public function onMessage(Connection $connection, Message $message): void {}
 *     public function onClose(Connection $connection, int $code, string $reason): void {}
 *     public function onError(Connection $connection, Throwable $error): void {}
 * };
 * $context = new ServerContext($handler, new HandshakeNegotiator(), new ConnectionPool(), new ServerOptions());
 *
 * $head = "GET /chat HTTP/1.1\r\nHost: shop.example.com\r\nUpgrade: websocket\r\n"
 *     . "Connection: Upgrade\r\nSec-WebSocket-Version: 13\r\n"
 *     . "Sec-WebSocket-Key: " . base64_encode('the sample nonce') . "\r\n\r\n";
 * (new Session('203.0.113.9:51234', $context))->receive($head);
 *
 * assert(count($context->pool) === 1);   // the accepted connection joined the shared pool
 * ```
 *
 * References: ADR-004.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-4.2
 *
 * @api
 */
final readonly class ServerContext
{
    public function __construct(
        public MessageHandler $handler,
        public HandshakeNegotiator $negotiator,
        public ConnectionPool $pool,
        public ServerOptions $options,
    ) {}
}
