<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

// ── Exception: ConnectionException ───────────────────────────────────
// A connection or a server that cannot go on (codes 1850, 1851).
// ─────────────────────────────────────────────────────────────────────

/**
 * A send on a connection that is closing or closed, or a server that
 * cannot listen on its address.
 *
 * Implemented by the final failures BindFailedException (WS_1851),
 * ConnectionClosedException (WS_1850). Since 6.0.0 it is an interface:
 * each failure is its own final class (ADR-008), and a catch of this name
 * keeps working.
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
 *     try { $connection->send($message); } catch (ConnectionException $e) { $logger->info($e->getMessage()); }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface ConnectionException extends WebSocketException {}
