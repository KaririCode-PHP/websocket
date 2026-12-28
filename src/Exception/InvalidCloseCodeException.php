<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: InvalidCloseCodeException ─────────────────────────────
// A Close code a peer may not send (code 1813).
// ─────────────────────────────────────────────────────────────────────

/**
 * A Close frame from a client carries a status code a peer may not send,
 * such as 1005, 1006 or 1015; 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1813
 * (WsCode::InvalidCloseCode). Its private constructor fixes the code; each
 * named constructor states one rule. It implements FrameException, so a
 * catch of that name takes it with the other failures of its block.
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
 * use KaririCode\WebSocket\Core\Frame\ClosePayload;
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\InvalidCloseCodeException;
 *
 * try {
 *     ClosePayload::parse("\x03\xED");   // 1005
 * } catch (InvalidCloseCodeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::ProtocolError);
 * ```
 *
 * References: RFC 6455 §7.4.1, §7.4.2; ADR-001; KaririCode Specification
 * 4.8.1 §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidCloseCodeException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::InvalidCloseCode, message: $message);
    }

    public static function notSendableByPeer(): self
    {
        return new self('The Close frame carries a status code a peer may not send.');
    }
}
