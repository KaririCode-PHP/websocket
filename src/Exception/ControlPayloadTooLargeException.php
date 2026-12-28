<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: ControlPayloadTooLargeException ───────────────────────
// An outgoing control frame above 125 bytes (code 1844).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application builds a Close, Ping or Pong frame with more than 125
 * bytes, or a fragmented one. The code that builds the message fixes it
 * (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1844
 * (WsCode::ControlPayloadTooLarge). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\WebSocket\Exception\ControlPayloadTooLargeException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     Frame::ping(str_repeat('a', 126));
 * } catch (ControlPayloadTooLargeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::ControlPayloadTooLarge);
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ControlPayloadTooLargeException extends ConfigurationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::ControlPayloadTooLarge, message: $message);
    }

    public static function above125Bytes(): self
    {
        return new self('A control frame carries at most 125 bytes and cannot be fragmented.');
    }
}
