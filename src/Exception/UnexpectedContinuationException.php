<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: UnexpectedContinuationException ───────────────────────
// A continuation frame without a message (code 1809).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client sends a continuation frame while no fragmented message is open;
 * 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1809
 * (WsCode::UnexpectedContinuation). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * FrameException, so a catch of that name takes it with the other failures
 * of its block.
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
 * use KaririCode\WebSocket\Exception\UnexpectedContinuationException;
 *
 * $assembler = new MessageAssembler();
 * try {
 *     $assembler->feed(Frame::continuation('tail'));
 * } catch (UnexpectedContinuationException $e) {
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
final class UnexpectedContinuationException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::UnexpectedContinuation, message: $message);
    }

    public static function withoutMessage(): self
    {
        return new self('A continuation frame arrived without a message to continue.');
    }
}
