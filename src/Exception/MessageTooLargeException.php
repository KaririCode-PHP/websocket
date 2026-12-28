<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: MessageTooLargeException ──────────────────────────────
// A message above the configured limit (code 1808).
// ─────────────────────────────────────────────────────────────────────

/**
 * The fragments of a client message add up to more than the configured
 * message limit; 1009.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1808
 * (WsCode::MessageTooLarge). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Exception\MessageTooLargeException;
 *
 * $assembler = new MessageAssembler(maxMessageSize: 8);
 * $assembler->feed(Frame::text('12345', fin: false));
 * try {
 *     $assembler->feed(Frame::continuation('6789'));
 * } catch (MessageTooLargeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::MessageTooBig);
 * ```
 *
 * References: RFC 6455 §7.4.1; ADR-001; KaririCode Specification 4.8.1
 * §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class MessageTooLargeException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::MessageTooBig;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::MessageTooLarge, message: $message);
    }

    public static function aboveLimit(): self
    {
        return new self('The message exceeds the configured limit.');
    }
}
