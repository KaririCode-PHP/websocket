<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidSubprotocolException ───────────────────────────
// A subprotocol that is not an HTTP token (code 1863).
// ─────────────────────────────────────────────────────────────────────

/**
 * A subprotocol in the configuration is not an HTTP token. The subprotocol
 * is the application's own, quoted, and typed data.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1863
 * (WsCode::InvalidSubprotocol). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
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
 * use KaririCode\WebSocket\Exception\InvalidSubprotocolException;
 *
 * try {
 *     new HandshakeNegotiator(subprotocols: ['chat v2']);
 * } catch (InvalidSubprotocolException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->subprotocol === 'chat v2');
 * ```
 *
 * References: ADR-005; KaririCode Specification 4.8.1 §8.4; ADR-003,
 * ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidSubprotocolException extends ConfigurationException implements InvalidConfigurationException
{
    /** The subprotocol as configured. */
    public private(set) string $subprotocol = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::InvalidSubprotocol, message: $message);
    }

    public static function notAToken(string $subprotocol): self
    {
        $failure = new self('The subprotocol ' . self::quote($subprotocol) . ' is not an HTTP token.');
        $failure->subprotocol = $subprotocol;

        return $failure;
    }
}
