<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Handshake;

/**
 * The server's answer to an accepted opening handshake: the bytes of the
 * 101 Switching Protocols response and the subprotocol it selected, if
 * any, which the connection then reports to the application.
 *
 * ARFA 1.3: P1 (immutable). Spec V4.3.3: final readonly Value Object.
 *
 * Preconditions: built by HandshakeNegotiator::negotiate().
 *
 * Thread-safety: immutable; safe to share.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
 * use KaririCode\WebSocket\Core\Handshake\HandshakeRequest;
 *
 * $negotiator = new HandshakeNegotiator(subprotocols: ['chat.v2']);
 * $response = $negotiator->negotiate(new HandshakeRequest('/chat', [
 *     'host' => ['shop.example.com'], 'upgrade' => ['websocket'], 'connection' => ['Upgrade'],
 *     'sec-websocket-version' => ['13'], 'sec-websocket-key' => [base64_encode('the sample nonce')],
 *     'sec-websocket-protocol' => ['chat.v1, chat.v2'],
 * ]));
 *
 * assert($response->subprotocol === 'chat.v2');
 * assert(str_contains($response->head, "Sec-WebSocket-Protocol: chat.v2\r\n"));
 * ```
 *
 * References: RFC 6455 §4.2.2 (server handshake), §1.9 (subprotocols);
 * ADR-005.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-4.2.2
 *
 * @api
 */
final readonly class HandshakeResponse
{
    public function __construct(
        public string $head,
        public ?string $subprotocol = null,
    ) {}
}
