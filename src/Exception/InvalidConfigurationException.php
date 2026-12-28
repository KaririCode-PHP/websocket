<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

// ── Exception: InvalidConfigurationException ─────────────────────────
// The server configured wrong (codes 1860–1863).
// ─────────────────────────────────────────────────────────────────────

/**
 * The server was configured wrong: a size limit below one, a negative
 * timeout, an allowed origin or a subprotocol of the wrong form. The names
 * and values in messages come from the application's own configuration.
 *
 * Implemented by the final failures InvalidLimitException (WS_1860),
 * InvalidOriginException (WS_1862), InvalidSubprotocolException (WS_1863),
 * InvalidTimeoutException (WS_1861). Since 6.0.0 it is an interface: each
 * failure is its own final class (ADR-008), and a catch of this name keeps
 * working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Core\Server\ServerOptions;
 * use KaririCode\WebSocket\Exception\InvalidConfigurationException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     new ServerOptions(maxMessageSize: 0);
 * } catch (InvalidConfigurationException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::NonPositiveLimit);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidConfigurationException extends WebSocketException {}
