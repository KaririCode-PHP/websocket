<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidOriginException ────────────────────────────────
// An allowed origin of the wrong form (code 1862).
// ─────────────────────────────────────────────────────────────────────

/**
 * An allowed origin in the configuration is not scheme://host[:port]. The
 * origin is the application's own, quoted, and typed data.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1862
 * (WsCode::InvalidOrigin). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Exception\InvalidOriginException;
 *
 * try {
 *     new HandshakeNegotiator(allowedOrigins: ['example.com']);
 * } catch (InvalidOriginException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->origin === 'example.com');
 * ```
 *
 * References: ADR-005; KaririCode Specification 4.8.1 §8.4; ADR-003,
 * ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidOriginException extends ConfigurationException implements InvalidConfigurationException
{
    /** The origin as configured. */
    public private(set) string $origin = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::InvalidOrigin, message: $message);
    }

    public static function notSchemeHostPort(string $origin): self
    {
        $failure = new self('The allowed origin ' . self::quote($origin) . ' is not scheme://host[:port].');
        $failure->origin = $origin;

        return $failure;
    }
}
