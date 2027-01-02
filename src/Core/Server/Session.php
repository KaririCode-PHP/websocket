<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Server;

use KaririCode\Exception\Category;
use KaririCode\Exception\Failure;
use KaririCode\WebSocket\Core\Connection\WebSocketConnection;
use KaririCode\WebSocket\Core\Frame\ClosePayload;
use KaririCode\WebSocket\Core\Frame\Frame;
use KaririCode\WebSocket\Core\Frame\FrameParser;
use KaririCode\WebSocket\Core\Frame\MessageAssembler;
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Core\Message\Message;
use KaririCode\WebSocket\Enum\CloseCode;
use KaririCode\WebSocket\Enum\ConnectionState;
use KaririCode\WebSocket\Enum\Opcode;
use KaririCode\WebSocket\Exception\ConnectionException;
use KaririCode\WebSocket\Exception\FrameException;
use KaririCode\WebSocket\Exception\HandshakeException;

/**
 * The protocol of one client socket, without the socket: bytes in through
 * receive(), bytes out through pending() or chunk(), and written(). It runs
 * the opening handshake (a refusal gets a fixed HTTP response and the socket
 * closes), then the frames: pings get pongs, pongs are ignored, a Close is
 * echoed and the server closes first (RFC 6455 §7.1.1), data frames become
 * messages, and a protocol error sends a Close with its code before the
 * socket closes (§7.1.7). Bytes the client sends right after its handshake
 * are kept for the frame parser. The handler hears onOpen, onMessage and
 * onError, and onClose exactly once, with 1006 when the TCP connection ends
 * without a Close from the client. An exception from onOpen or onMessage
 * goes to onError and never stops the server; then its category answers it
 * (ADR-007): a fault the client can act on travels as a message
 * (Message::failure()) and the connection stays open; Unauthenticated
 * closes with 1008, Runtime with 1013, and any other fault of the server,
 * or a failure of this package that the handler caused, with 1011. When the
 * exception's own text for the client cannot be read, onError hears that
 * second error too, and the connection closes with 1011. An exception from
 * onOpen always ends the connection: where the category is answered with a
 * message, a Close 1008 follows it, and nothing the client sends reaches
 * onMessage.
 *
 * ARFA 1.3: P2 (bytes → frames → messages → handler, and back). Spec
 * V4.3.3: final; the per-connection state lives here, the I/O in
 * WebSocketServer.
 *
 * Preconditions: one session per accepted socket; the server calls tick()
 * every loop round and end() when it closes the socket.
 *
 * Thread-safety: holds the state of one connection; use it from the event
 * loop only.
 *
 * Side effects: calls the handler; adds the connection to the pool when
 * the handshake succeeds.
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
 * $session = new Session('203.0.113.9:51234', $context);
 *
 * $head = "GET /chat HTTP/1.1\r\nHost: shop.example.com\r\nUpgrade: websocket\r\n"
 *     . "Connection: Upgrade\r\nSec-WebSocket-Version: 13\r\n"
 *     . "Sec-WebSocket-Key: " . base64_encode('the sample nonce') . "\r\n\r\n";
 * $session->receive($head);   // the bytes a socket would have read
 *
 * $output = $session->pending();   // the bytes to write back
 * assert(str_starts_with($output, 'HTTP/1.1 101') && str_ends_with($output, 'welcome'));
 * $session->written(strlen($output));
 * assert($session->pending() === '');
 * ```
 *
 * References: RFC 6455 §4.2, §5.4, §5.5, §7.1.1–§7.1.7, §7.4.1; ADR-002,
 * ADR-004, ADR-007; KaririCode Specification ADR-001 (decision 5).
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-7.1
 *
 * @api
 */
final class Session
{
    private string $input = '';

    /** The bytes of $input the frame parser has used since the last receive(). */
    private int $consumed = 0;

    private string $output = '';

    /** The bytes of $output the socket has taken; written() cuts them off in large pieces. */
    private int $sent = 0;

    private ?WebSocketConnection $connection = null;

    /** The socket closes once the output is written. */
    private bool $finished = false;

    private bool $reported = false;

    /** When tick() first saw the current wait for a client that is closing: for its Close, or for it to take the output. */
    private ?float $waitingSince = null;

    private readonly FrameParser $parser;

    private readonly MessageAssembler $assembler;

    public function __construct(
        private readonly string $remoteAddress,
        private readonly ServerContext $context,
    ) {
        $this->parser = new FrameParser($context->options->maxPayloadSize);
        $this->assembler = new MessageAssembler($context->options->maxMessageSize);
    }

    public function connection(): ?WebSocketConnection
    {
        return $this->connection;
    }

    public function receive(string $bytes): void
    {
        if ($this->finished) {
            return;
        }

        $this->input .= $bytes;

        if ($this->connection === null) {
            $this->handshake();

            return;
        }

        $this->frames($this->connection);
    }

    /**
     * The bytes waiting for the socket, the connection's outbox included.
     * After a partial write this copies the rest: a loop that writes a large
     * output in many steps takes chunk() instead.
     */
    public function pending(): string
    {
        $this->collect();
        $this->cut();

        return $this->output;
    }

    /** How many bytes wait for the socket, the connection's outbox included. */
    public function unsent(): int
    {
        $this->collect();

        return strlen($this->output) - $this->sent;
    }

    /** The first bytes that wait for the socket, at most $limit; they stay until written() says they left. */
    public function chunk(int $limit): string
    {
        $this->collect();

        return substr($this->output, $this->sent, $limit);
    }

    public function written(int $bytes): void
    {
        $this->sent += $bytes;

        // Cutting only when at least half has left copies each byte once on average; a cut per write was quadratic.
        if ($this->sent * 2 >= strlen($this->output)) {
            $this->cut();
        }

        if ($bytes > 0) {
            $this->waitingSince = null;   // the client still reads: tick() starts a new wait
        }
    }

    /** True when the socket should close now: the session is over and its output is written. */
    public function isDone(): bool
    {
        return $this->finished && $this->unsent() === 0;
    }

    /**
     * Gives up on a client that is closing and, for $timeout seconds,
     * neither answers the server's Close nor takes any output. The output
     * always gets one round to be written; with a timeout of zero, the first
     * round in which the socket takes nothing drops the rest.
     */
    public function tick(float $now, float $timeout): void
    {
        if (!$this->finished && $this->connection?->state() !== ConnectionState::Closing) {
            return;
        }

        $offered = $this->waitingSince !== null;
        $this->waitingSince ??= $now;

        if ($now - $this->waitingSince < $timeout) {
            return;
        }

        $this->finished = true;

        if ($offered) {
            $this->discardOutput();
        }
    }

    /** Queues a Close with $code for an open connection and ends the session (server shutdown). */
    public function shutdown(CloseCode $code): void
    {
        $this->connection?->close($code, $code->reason());
        $this->finished = true;
        $this->report($code->value, $code->reason());
    }

    /** The socket is closed: the connection is Closed, and onClose hears 1006 if nothing was reported. */
    public function end(): void
    {
        $this->finished = true;
        $this->discardOutput();
        $this->connection?->markClosed();
        $this->report(CloseCode::AbnormalClosure->value, '');
    }

    private function collect(): void
    {
        $this->output .= $this->connection?->takeOutput() ?? '';
    }

    private function cut(): void
    {
        $this->output = substr($this->output, $this->sent);
        $this->sent = 0;
    }

    private function discardOutput(): void
    {
        $this->connection?->takeOutput();
        $this->output = '';
        $this->sent = 0;
    }

    private function handshake(): void
    {
        $negotiator = $this->context->negotiator;

        try {
            $head = $negotiator->head($this->input);

            if ($head === null) {
                return;
            }

            $request = $negotiator->parseRequest($head);
            $response = $negotiator->negotiate($request);
        } catch (HandshakeException $e) {
            $this->output = HandshakeNegotiator::rejection($e->status);
            $this->finished = true;

            return;
        }

        $this->input = substr($this->input, strlen($head));
        $this->output = $response->head;
        $connection = new WebSocketConnection(id: bin2hex(random_bytes(8)), remoteAddress: $this->remoteAddress, request: $request, subprotocol: $response->subprotocol);
        $this->connection = $connection;
        $this->context->pool->add($connection);
        $this->open($connection);
        $this->frames($connection);
    }

    private function frames(WebSocketConnection $connection): void
    {
        while (!$this->finished && ($frame = $this->nextFrame($connection)) !== null) {
            if ($frame->opcode === Opcode::Ping) {
                $connection->pong($frame->payload);
            } elseif ($frame->opcode === Opcode::Close) {
                $this->closeReceived($connection, $frame->payload);
            } elseif ($frame->opcode !== Opcode::Pong) {
                $this->data($connection, $frame);
            }
        }

        // One cut per receive(): cutting after each frame made a burst of small frames quadratic.
        $this->input = substr($this->input, $this->consumed);
        $this->consumed = 0;
    }

    private function nextFrame(WebSocketConnection $connection): ?Frame
    {
        try {
            $result = $this->parser->parse($this->input, $this->consumed);
        } catch (FrameException $e) {
            $this->fail($connection, $e);

            return null;
        }

        if ($result === null) {
            return null;
        }

        $this->consumed += $result[1];

        return $result[0];
    }

    /** Data after the server sent its Close is discarded (RFC 6455 §1.4). */
    private function data(WebSocketConnection $connection, Frame $frame): void
    {
        if ($connection->state() !== ConnectionState::Open) {
            return;
        }

        try {
            $message = $this->assembler->feed($frame);
        } catch (FrameException $e) {
            $this->fail($connection, $e);

            return;
        }

        if ($message !== null) {
            $this->deliver($connection, $message);
        }
    }

    private function closeReceived(WebSocketConnection $connection, string $payload): void
    {
        try {
            $close = ClosePayload::parse($payload);
        } catch (FrameException $e) {
            $this->fail($connection, $e);

            return;
        }

        $connection->respondToClose($close->code);
        $this->finished = true;
        $this->report($close->status(), $close->reason);
    }

    /** Fails the connection (RFC 6455 §7.1.7): Close with the code of the rule, then the socket closes. */
    private function fail(WebSocketConnection $connection, FrameException $e): void
    {
        $this->notify($connection, $e);
        $connection->close($e->closeCode, $e->closeCode->reason());
        $this->finished = true;
        $this->report($e->closeCode->value, $e->closeCode->reason());
    }

    /**
     * A connection whose onOpen failed was never opened for the application,
     * so it ends whatever the category: 1008 follows an answer that left it
     * open, and close() changes nothing on a connection that is closing.
     */
    private function open(WebSocketConnection $connection): void
    {
        try {
            $this->context->handler->onOpen($connection);
        } catch (\Throwable $e) {
            $this->answer($connection, $e);
            $connection->close(CloseCode::PolicyViolation, CloseCode::PolicyViolation->reason());
        }
    }

    private function deliver(WebSocketConnection $connection, Message $message): void
    {
        try {
            $this->context->handler->onMessage($connection, $message);
        } catch (\Throwable $e) {
            $this->answer($connection, $e);
        }
    }

    /**
     * Gives an exception from a handler to onError, then answers it by its
     * category. onError may close the connection itself, and then no message
     * follows.
     */
    private function answer(WebSocketConnection $connection, \Throwable $error): void
    {
        $this->notify($connection, $error);
        $close = self::closeCodeFor($error);

        if ($close !== null) {
            $connection->close($close, $close->reason());
        } elseif ($connection->state() === ConnectionState::Open) {
            $this->explain($connection, $error);
        }
    }

    /**
     * Sends the text of $error to the client. That text comes from the
     * exception's own code (ClientSafe::clientMessage()): when it throws, no
     * answer is left to give, and only this connection ends, with 1011.
     */
    private function explain(WebSocketConnection $connection, \Throwable $error): void
    {
        try {
            $connection->send(Message::failure(Failure::of($error)));
        } catch (\Throwable $e) {
            $this->notify($connection, $e);
            $connection->close(CloseCode::InternalError, CloseCode::InternalError->reason());
        }
    }

    /**
     * The close code of a failure of the connection, null for an error the
     * client can act on (Specification ADR-001, decision 5). A call on a
     * connection that is no longer open is the handler's own mistake,
     * whatever its family says; a Message this package refused is a
     * Configuration failure, which closes with 1011 by its family (ADR-008).
     */
    private static function closeCodeFor(\Throwable $error): ?CloseCode
    {
        if ($error instanceof ConnectionException) {
            return CloseCode::InternalError;
        }

        return match (Category::of($error)) {
            Category::Unauthenticated => CloseCode::PolicyViolation,
            Category::Runtime => CloseCode::TryAgainLater,
            Category::Configuration, Category::ContainerFailure, Category::Internal => CloseCode::InternalError,
            Category::Validation, Category::Protocol, Category::NotFound, Category::PermissionDenied,
            Category::Conflict, Category::ResourceExhausted, Category::DeadlineExceeded => null,
        };
    }

    private function notify(WebSocketConnection $connection, \Throwable $error): void
    {
        try {
            $this->context->handler->onError($connection, $error);
        } catch (\Throwable) {
            // The error channel itself failed; nothing is left to report to, and the loop must go on.
        }
    }

    private function report(int $code, string $reason): void
    {
        $connection = $this->connection;

        if ($this->reported || $connection === null) {
            return;
        }

        $this->reported = true;

        try {
            // By position, as the other callbacks: a handler may name its parameters differently
            $this->context->handler->onClose(...[$connection, $code, $reason]);
        } catch (\Throwable $e) {
            $this->notify($connection, $e);
        }
    }
}
