<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: InvalidUtf8Exception ──────────────────────────────────
// A text message that is not UTF-8 (code 1811).
// ─────────────────────────────────────────────────────────────────────

/**
 * A text message from a client is not valid UTF-8; the server fails the
 * connection with 1007.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1811
 * (WsCode::InvalidUtf8). Its private constructor fixes the code; each
 * named constructor states one rule. It implements FrameException, so a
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
 * use KaririCode\WebSocket\Core\Frame\Frame;
 * use KaririCode\WebSocket\Core\Frame\MessageAssembler;
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\InvalidUtf8Exception;
 *
 * $assembler = new MessageAssembler();
 * try {
 *     $assembler->feed(Frame::text("\xC3\x28"));
 * } catch (InvalidUtf8Exception $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::InvalidPayload);
 * ```
 *
 * References: RFC 6455 §5.6, §8.1; ADR-001; KaririCode Specification 4.8.1
 * §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidUtf8Exception extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::InvalidPayload;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::InvalidUtf8, message: $message);
    }

    public static function inTextMessage(): self
    {
        return new self('A text message must be valid UTF-8.');
    }
}
