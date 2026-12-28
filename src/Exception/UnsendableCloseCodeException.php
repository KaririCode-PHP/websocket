<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: UnsendableCloseCodeException ──────────────────────────
// An outgoing close code a peer may not send (code 1843).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application closes with a code no endpoint may send, such as 1005,
 * 1006 or 1015. The code is typed data. The code that builds the message
 * fixes it (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1843
 * (WsCode::UnsendableCloseCode). Its private constructor fixes the code;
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
 * use KaririCode\WebSocket\Exception\UnsendableCloseCodeException;
 *
 * try {
 *     Frame::close(1006);
 * } catch (UnsendableCloseCodeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->requested === 1006);
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class UnsendableCloseCodeException extends ConfigurationException implements InvalidMessageException
{
    /** The close code the application asked for. */
    public private(set) int $requested = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::UnsendableCloseCode, message: $message);
    }

    public static function reserved(int $requested): self
    {
        $failure = new self('This close code may not be sent; use 1000-1003, 1007-1014 or 3000-4999.');
        $failure->requested = $requested;

        return $failure;
    }
}
