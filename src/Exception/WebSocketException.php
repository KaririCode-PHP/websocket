<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: WebSocketException ────────────────────────────────────
// Every failure of kariricode/websocket (codes 1800–1899).
// ─────────────────────────────────────────────────────────────────────

/**
 * Marks every exception kariricode/websocket throws, so a caller can catch
 * the package's failures in one clause and read their code: a client frame
 * or handshake that breaks RFC 6455, an outgoing message of the wrong form,
 * a connection or a server that cannot go on, the server configured wrong,
 * the router normalizer given something other than a connection.
 *
 * Preconditions: implemented only by this package's exceptions; each
 * carries a WsCode.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $server->listen('0.0.0.0', 8080);
 *     } catch (WebSocketException $e) {
 *         $logger->error($e->getMessage(), ['code' => $e->errorCode->value]);   // "[WS_1851] The server could not listen ..."
 *     }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @since 6.0.0
 *
 * @api
 */
interface WebSocketException extends Throwable
{
    /** The failure's code, a case of WsCode. */
    public ErrorCode $errorCode { get; }
}
