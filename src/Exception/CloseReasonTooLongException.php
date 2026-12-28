<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: CloseReasonTooLongException ───────────────────────────
// An outgoing close reason above 123 bytes (code 1841).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application closes with a reason longer than the 123 bytes a Close
 * frame leaves for it. The code that builds the message fixes it (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1841
 * (WsCode::CloseReasonTooLong). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidMessageException, so a catch of that name takes it with the other
 * failures of its block.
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
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\CloseReasonTooLongException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     Frame::close(CloseCode::NormalClosure, str_repeat('a', 124));
 * } catch (CloseReasonTooLongException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::CloseReasonTooLong);
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class CloseReasonTooLongException extends ConfigurationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::CloseReasonTooLong, message: $message);
    }

    public static function above123Bytes(): self
    {
        return new self('A close reason holds at most 123 bytes.');
    }
}
