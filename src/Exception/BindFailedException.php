<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\RuntimeException;

// ── Exception: BindFailedException ───────────────────────────────────
// A server that cannot listen on its address (code 1851).
// ─────────────────────────────────────────────────────────────────────

/**
 * The server cannot listen on the address it was given: the port is taken
 * or the process may not bind it. The address is typed data, kept out of
 * the message like the listen address of kariricode/runtime.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Runtime failure, code WS_1851
 * (WsCode::BindFailed). Its private constructor fixes the code; each named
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
 * use KaririCode\WebSocket\Contract\Connection;
 * use KaririCode\WebSocket\Contract\MessageHandler;
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Core\Server\WebSocketServer;
 * use KaririCode\WebSocket\Exception\BindFailedException;
 * use KaririCode\WebSocket\Exception\WsCode;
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
 * $first = new WebSocketServer($handler);
 * $first->listen('127.0.0.1', 0);
 * $port = (int) substr((string) strrchr((string) $first->address(), ':'), 1);
 * $second = new WebSocketServer($handler);   // the port is now taken
 *
 * try {
 *     $second->listen('127.0.0.1', $port);
 * } catch (BindFailedException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::BindFailed);
 * assert($refused->address === 'tcp://127.0.0.1:' . $port);
 * $first->stop();
 * ```
 *
 * References: ADR-004; KaririCode Specification 4.8.1 §8.4; ADR-003,
 * ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class BindFailedException extends RuntimeException implements ConnectionException
{
    /** The address the server tried, tcp://host:port. */
    public private(set) string $address = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::BindFailed, message: $message);
    }

    public static function onAddress(string $address): self
    {
        $failure = new self('The server could not listen on its address; the port is taken or may not be bound.');
        $failure->address = $address;

        return $failure;
    }
}
