<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: InterleavedDataFrameException ─────────────────────────
// A data frame inside a fragmented message (code 1810).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client starts a new text or binary message before its fragmented
 * message ended; 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1810
 * (WsCode::InterleavedDataFrame). Its private constructor fixes the code;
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
 * use KaririCode\WebSocket\Core\Frame\Frame;
 * use KaririCode\WebSocket\Core\Frame\MessageAssembler;
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\InterleavedDataFrameException;
 *
 * $assembler = new MessageAssembler();
 * $assembler->feed(Frame::text('a', fin: false));
 * try {
 *     $assembler->feed(Frame::text('b'));
 * } catch (InterleavedDataFrameException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::ProtocolError);
 * ```
 *
 * References: RFC 6455 §5.4; ADR-001; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InterleavedDataFrameException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::InterleavedDataFrame, message: $message);
    }

    public static function beforeMessageEnded(): self
    {
        return new self('A new data frame arrived before the fragmented message ended.');
    }
}
