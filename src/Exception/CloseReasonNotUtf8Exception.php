<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: CloseReasonNotUtf8Exception ───────────────────────────
// An outgoing close reason that is not UTF-8 (code 1842).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application closes with a reason that is not valid UTF-8. The code
 * that builds the message fixes it (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1842
 * (WsCode::CloseReasonNotUtf8). Its private constructor fixes the code;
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
 * use KaririCode\WebSocket\Exception\CloseReasonNotUtf8Exception;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     Frame::close(CloseCode::NormalClosure, "\xC3\x28");
 * } catch (CloseReasonNotUtf8Exception $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::CloseReasonNotUtf8);
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class CloseReasonNotUtf8Exception extends ConfigurationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::CloseReasonNotUtf8, message: $message);
    }

    public static function forClose(): self
    {
        return new self('A close reason must be valid UTF-8.');
    }
}
