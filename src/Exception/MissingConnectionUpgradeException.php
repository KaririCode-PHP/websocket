<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;

// ── Exception: MissingConnectionUpgradeException ─────────────────────
// A handshake whose Connection lacks Upgrade (code 1827).
// ─────────────────────────────────────────────────────────────────────

/**
 * The Connection header of a handshake does not list "Upgrade"; 400.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1827
 * (WsCode::MissingConnectionUpgrade). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * HandshakeException, so a catch of that name takes it with the other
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
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 * use KaririCode\WebSocket\Exception\MissingConnectionUpgradeException;
 *
 * $negotiator = new HandshakeNegotiator();
 * $request = new HandshakeRequest('/chat', [
 *     'host' => ['shop.example.com'], 'upgrade' => ['websocket'], 'connection' => ['close'],
 *     'sec-websocket-version' => ['13'],
 *     'sec-websocket-key' => [base64_encode('the sample nonce')],
 * ]);
 * try {
 *     $negotiator->negotiate($request);
 * } catch (MissingConnectionUpgradeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->status === 400);
 * ```
 *
 * References: RFC 6455 §4.2.1; ADR-005; KaririCode Specification 4.8.1
 * §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class MissingConnectionUpgradeException extends ProtocolException implements HandshakeException
{
    /** The HTTP status the server answers the handshake with. */
    public private(set) int $status = 400;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::MissingConnectionUpgrade, message: $message);
    }

    public static function withoutUpgrade(): self
    {
        return new self('The Connection header must list "Upgrade".');
    }
}
