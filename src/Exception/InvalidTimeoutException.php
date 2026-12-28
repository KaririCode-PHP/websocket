<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidTimeoutException ───────────────────────────────
// A timeout below zero (code 1861).
// ─────────────────────────────────────────────────────────────────────

/**
 * A timeout below zero seconds. The timeout is named, quoted.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1861
 * (WsCode::NegativeTimeout). Its private constructor fixes the code; each
 * named constructor states one rule. It implements
 * InvalidConfigurationException, so a catch of that name takes it with the
 * other failures of its block.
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
 * use KaririCode\WebSocket\Core\Server\ServerOptions;
 * use KaririCode\WebSocket\Exception\InvalidTimeoutException;
 *
 * try {
 *     new ServerOptions(closeTimeout: -1.0);
 * } catch (InvalidTimeoutException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->timeout === 'closeTimeout');
 * ```
 *
 * References: ADR-004; KaririCode Specification 4.8.1 §8.4; ADR-003,
 * ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidTimeoutException extends ConfigurationException implements InvalidConfigurationException
{
    /** The timeout, as the constructor names it. */
    public private(set) string $timeout = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::NegativeTimeout, message: $message);
    }

    public static function negative(string $timeout): self
    {
        $failure = new self('The timeout ' . self::quote($timeout) . ' must be zero or more seconds.');
        $failure->timeout = $timeout;

        return $failure;
    }
}
