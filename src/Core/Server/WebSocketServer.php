<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Server;

use KaririCode\WebSocket\Contract\MessageHandler;
use KaririCode\WebSocket\Core\Connection\ConnectionPool;
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Enum\CloseCode;
use KaririCode\WebSocket\Exception\BindFailedException;

/**
 * Serves browsers and other WebSocket clients from one PHP process, so an
 * application can push data to them at any moment. It runs on non-blocking
 * sockets and stream_select(): each round of tick() accepts new clients, feeds the
 * bytes it reads to their sessions, writes pending output to each socket
 * while it has room (the rest waits for the next round, so a partial write
 * never loses a frame), and closes the sockets whose sessions are over, a
 * client that holds more unsent output than the limit, and a client that is
 * closing and neither answers the server's Close nor reads in time. start()
 * binds and loops until stop(), which any callback of the handler may call;
 * listen() and tick() let a caller drive the loop itself.
 *
 * ARFA 1.3: P2 (sockets ↔ sessions). Spec V4.3.3: final; the socket state
 * of one process.
 *
 * Preconditions: the handler's methods return quickly (they run inside
 * the loop). TLS terminates in front of the server (a reverse proxy), or
 * the caller builds its own loop on Integration\TlsContext; the loop
 * itself speaks plain TCP. stream_select() handles descriptors below
 * FD_SETSIZE (1024 on common Linux builds), so a client whose socket is
 * numbered there or above is closed when it connects: beyond a few hundred
 * connections per process, an event loop extension or another runtime
 * fits better.
 *
 * Thread-safety: one process, one thread; not shareable.
 *
 * Side effects: binds a TCP socket, accepts, reads, writes and closes
 * client sockets; calls the handler.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Contract\Connection;
 * use KaririCode\WebSocket\Contract\MessageHandler;
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Core\Server\ServerOptions;
 * use KaririCode\WebSocket\Core\Server\WebSocketServer;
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
 * $server = new WebSocketServer($handler, options: new ServerOptions(selectTimeout: 0.01));
 * $server->listen('127.0.0.1', 0);   // any free port; in production, call start()
 *
 * $client = stream_socket_client('tcp://' . $server->address());
 * assert($client !== false);
 * $head = "GET /chat HTTP/1.1\r\nHost: shop.example.com\r\nUpgrade: websocket\r\n"
 *     . "Connection: Upgrade\r\nSec-WebSocket-Version: 13\r\n"
 *     . "Sec-WebSocket-Key: " . base64_encode('the sample nonce') . "\r\n\r\n";
 * fwrite($client, $head);
 * for ($round = 0; $round < 5; ++$round) {
 *     $server->tick();
 * }
 *
 * assert(count($server->connections()) === 1);
 * assert(str_starts_with((string) fread($client, 4096), 'HTTP/1.1 101'));
 * $server->stop();
 * fclose($client);
 * ```
 *
 * References: RFC 6455 §4.2, §7.1.1 (the server closes the TCP connection
 * first); PHP manual, stream_socket_server(), stream_select(); ADR-004.
 *
 * @see https://www.php.net/manual/en/function.stream-select.php
 *
 * @api
 */
final class WebSocketServer
{
    /** The bytes given to one fwrite(): after a partial write only these were copied, not the whole output. */
    private const int WRITE_CHUNK = 262_144;

    /** @var resource|null */
    private mixed $socket = null;

    /** @var array<int, array{resource, Session}> client socket id => socket and session */
    private array $clients = [];

    private bool $running = false;

    private readonly ServerContext $context;

    public function __construct(
        MessageHandler $handler,
        HandshakeNegotiator $negotiator = new HandshakeNegotiator(),
        ServerOptions $options = new ServerOptions(),
    ) {
        $this->context = new ServerContext(handler: $handler, negotiator: $negotiator, pool: new ConnectionPool(), options: $options);
    }

    public function connections(): ConnectionPool
    {
        return $this->context->pool;
    }

    /**
     * Binds and listens on $host:$port; port 0 takes a free port, which
     * address() reports. Accepted sockets have TCP_NODELAY: frames are
     * written whole, so Nagle's algorithm would only delay them.
     */
    public function listen(string $host, int $port): void
    {
        $address = sprintf('tcp://%s:%d', $host, $port);
        $context = stream_context_create(['socket' => ['backlog' => 128, 'tcp_nodelay' => true]]);
        $socket = Silently::run(static fn(): mixed => stream_socket_server($address, $code, $message, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context));

        if (!is_resource($socket)) {
            throw BindFailedException::onAddress($address);
        }

        $this->socket = $socket;
    }

    /** "host:port" of the listening socket, or null before listen() and after stop(). */
    public function address(): ?string
    {
        $address = $this->socket === null ? false : stream_socket_get_name($this->socket, false);

        return $address === false ? null : $address;
    }

    /** Listens and runs the loop until stop(). */
    public function start(string $host, int $port): void
    {
        $this->listen($host, $port);
        $this->running = true;

        while ($this->isRunning()) {
            $this->tick();
        }
    }

    public function isRunning(): bool
    {
        return $this->running;
    }

    /**
     * One round of the loop: waits up to the select timeout for sockets,
     * then serves them. Without a listening socket (before listen(), after
     * stop()) the round does nothing and the loop of start() ends.
     */
    public function tick(): void
    {
        if ($this->socket === null) {
            $this->running = false;

            return;
        }

        [$readable, $writable] = $this->ready($this->socket);

        foreach ($readable as $socket) {
            if ($socket === $this->socket) {
                $this->accept($socket);
            } else {
                $this->read($socket);
            }
        }

        foreach ($writable as $socket) {
            $this->write($socket);
        }

        $this->sweep(((float) hrtime(true)) / 1e9);
    }

    /**
     * Sends Going Away (1001) to every open connection, writes what each
     * socket takes at once, and closes every socket; the loop of start()
     * ends.
     */
    public function stop(): void
    {
        $this->running = false;
        $clients = $this->clients;
        $this->clients = [];   // onClose may call stop() again: each client is closed once

        foreach ($clients as [$socket, $session]) {
            $session->shutdown(CloseCode::GoingAway);
            $pending = $session->pending();
            Silently::run(static fn(): int|false => fwrite($socket, $pending));
            $this->drop($socket, $session);
        }

        if ($this->socket !== null) {
            $socket = $this->socket;
            $this->socket = null;
            Silently::run(static fn(): bool => fclose($socket));
        }
    }

    /**
     * @param resource $server
     *
     * @return array{array<array-key, resource>, array<array-key, resource>} readable and writable sockets
     */
    private function ready(mixed $server): array
    {
        $read = [$server];
        $write = [];

        foreach ($this->clients as [$socket, $session]) {
            $read[] = $socket;

            if ($session->unsent() > 0) {
                $write[] = $socket;
            }
        }

        $except = null;
        $timeout = $this->context->options->selectTimeout;
        $seconds = (int) $timeout;
        $microseconds = (int) (fmod($timeout, 1.0) * 1e6);
        $changed = Silently::run(static function () use (&$read, &$write, &$except, $seconds, $microseconds): int|false {
            return stream_select($read, $write, $except, $seconds, $microseconds);
        });

        return $changed === false ? [[], []] : [$read, $write];
    }

    /**
     * @param resource $server
     */
    private function accept(mixed $server): void
    {
        $peer = '';
        $client = Silently::run(static function () use ($server, &$peer): mixed {
            return stream_socket_accept($server, 0, $peer);
        });

        if (!is_resource($client)) {
            return;
        }

        if (!self::isSelectable($client)) {
            fclose($client);

            return;
        }

        stream_set_blocking($client, false);
        $this->clients[(int) $client] = [$client, new Session(self::text($peer), $this->context)];
    }

    /**
     * Whether stream_select() can watch the socket. One numbered FD_SETSIZE
     * or above makes it fail for every client, in each round, so the server
     * would serve nobody and never see that clients left.
     *
     * @param resource $socket
     */
    private static function isSelectable(mixed $socket): bool
    {
        $read = [$socket];
        $none = null;
        $warning = '';
        set_error_handler(static function (int $level, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });

        try {
            // [4] is EINTR: a signal ended the call, which says nothing about the socket
            return stream_select($read, $none, $none, 0) !== false || str_contains($warning, '[4]');
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @param resource $socket
     */
    private function read(mixed $socket): void
    {
        $session = $this->session($socket);

        if ($session === null) {
            return;
        }

        $chunk = $this->context->options->readChunk;
        $data = Silently::run(static fn(): string|false => fread($socket, $chunk));

        if ($data === '' && !feof($socket)) {
            return;
        }

        if ($data === false || $data === '') {
            $this->drop($socket, $session);

            return;
        }

        $session->receive($data);
    }

    /**
     * @param resource $socket
     */
    private function write(mixed $socket): void
    {
        $session = $this->session($socket);

        if ($session === null) {
            return;   // read() dropped it in this round
        }

        do {
            $chunk = $session->chunk(self::WRITE_CHUNK);
            $written = Silently::run(static fn(): int|false => fwrite($socket, $chunk));

            if ($written === false) {
                $this->drop($socket, $session);

                return;
            }

            $session->written($written);
        } while ($written === self::WRITE_CHUNK && $session->unsent() > 0 && self::hasRoom($socket));
    }

    /**
     * Whether select() still reports the socket as writable. One that is
     * filled to the last byte takes nothing again until about a third of its
     * buffer has left, so a slow reader would look like one that stopped.
     *
     * @param resource $socket
     */
    private static function hasRoom(mixed $socket): bool
    {
        $read = null;
        $write = [$socket];
        $except = null;

        return Silently::run(static function () use (&$read, &$write, &$except): int|false {
            return stream_select($read, $write, $except, 0);
        }) === 1;
    }

    /** Closes the sockets whose sessions are over or hold too much unsent output. */
    private function sweep(float $now): void
    {
        $options = $this->context->options;

        foreach ($this->clients as $id => [$socket, $session]) {
            if (!isset($this->clients[$id])) {
                continue;   // onClose of an earlier client called stop()
            }

            $session->tick($now, $options->closeTimeout);

            if ($session->isDone() || $session->unsent() > $options->maxBufferedOutput) {
                $this->drop($socket, $session);
            }
        }
    }

    /**
     * @param resource $socket
     */
    private function drop(mixed $socket, Session $session): void
    {
        unset($this->clients[(int) $socket]);
        $connection = $session->connection();

        if ($connection !== null) {
            $this->context->pool->remove($connection->id());
        }

        $session->end();
        Silently::run(static fn(): bool => fclose($socket));
    }

    /**
     * @param resource $socket
     */
    private function session(mixed $socket): ?Session
    {
        $entry = $this->clients[(int) $socket] ?? null;

        return $entry === null ? null : $entry[1];
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
