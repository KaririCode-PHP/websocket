<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: OriginRejectedException ───────────────────────────────
// A handshake from an origin not allowed (code 1830).
// ─────────────────────────────────────────────────────────────────────

/**
 * The Origin of a handshake is not among the allowed origins; 403. The
 * origin is not repeated (E-047).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1830
 * (WsCode::OriginRejected). Its private constructor fixes the code; each
 * named constructor states one rule. It implements HandshakeException, so
 * a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Exception\OriginRejectedException;
 *
 * $negotiator = new HandshakeNegotiator(allowedOrigins: ['https://shop.example.com']);
 * $request = new HandshakeRequest('/chat', [
 *     'host' => ['shop.example.com'], 'upgrade' => ['websocket'],
 *     'connection' => ['Upgrade'], 'sec-websocket-version' => ['13'],
 *     'sec-websocket-key' => [base64_encode('the sample nonce')],
 *     'origin' => ['https://evil.example.net'],
 * ]);
 * try {
 *     $negotiator->negotiate($request);
 * } catch (OriginRejectedException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->status === 403);
 * ```
 *
 * References: RFC 6455 §4.2.2, §10.2; ADR-005; KaririCode Specification
 * 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class OriginRejectedException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 403;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::OriginRejected, message: $message);
    }

    public static function notAllowed(): self
    {
        return new self('The Origin of the handshake is not allowed.');
    }
}
