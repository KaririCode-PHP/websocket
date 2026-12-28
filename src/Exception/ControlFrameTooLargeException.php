<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: ControlFrameTooLargeException ─────────────────────────
// A control frame above 125 bytes (code 1803).
// ─────────────────────────────────────────────────────────────────────

/**
 * A Close, Ping or Pong frame from a client carries more than 125 bytes;
 * 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1803
 * (WsCode::ControlFrameTooLarge). Its private constructor fixes the code;
 * each named constructor states one rule. It implements FrameException, so
 * a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\WebSocket\Core\Frame\FrameParser;
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\ControlFrameTooLargeException;
 *
 * $parser = new FrameParser();
 * try {
 *     $parser->parse("\x89\xFE\x00\xC8");   // a Ping announcing 200 bytes
 * } catch (ControlFrameTooLargeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::ProtocolError);
 * ```
 *
 * References: RFC 6455 §5.5; ADR-001; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ControlFrameTooLargeException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::ControlFrameTooLarge, message: $message);
    }

    public static function above125Bytes(): self
    {
        return new self('A control frame carries at most 125 bytes.');
    }
}
