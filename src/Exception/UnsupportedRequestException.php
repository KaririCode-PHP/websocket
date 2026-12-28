<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: UnsupportedRequestException ───────────────────────────
// WebSocketNormalizer given something other than a connection (code 1870).
// ─────────────────────────────────────────────────────────────────────

/**
 * WebSocketNormalizer::normalize() received something canNormalize()
 * refuses. The router asks canNormalize() first, so this marks a caller
 * that skipped that step (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1870
 * (WsCode::NotAConnection). Its private constructor fixes the code; each
 * named constructor states one rule.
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
 * use KaririCode\WebSocket\Exception\UnsupportedRequestException;
 * use KaririCode\WebSocket\Exception\WsCode;
 * use KaririCode\WebSocket\Integration\WebSocketNormalizer;
 *
 * try {
 *     (new WebSocketNormalizer())->normalize(new stdClass());
 * } catch (UnsupportedRequestException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::NotAConnection);
 * ```
 *
 * References: kariricode/router RequestNormalizer; ADR-002; KaririCode
 * Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class UnsupportedRequestException extends ConfigurationException implements WebSocketException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::NotAConnection, message: $message);
    }

    public static function notAConnection(): self
    {
        return new self('WebSocketNormalizer::normalize() needs a WebSocket connection; call canNormalize() first.');
    }
}
