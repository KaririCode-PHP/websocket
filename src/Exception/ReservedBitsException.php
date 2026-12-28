<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: ReservedBitsException ─────────────────────────────────
// A frame with RSV bits and no extension (code 1801).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client frame sets RSV1, RSV2 or RSV3 while no extension was
 * negotiated; 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1801
 * (WsCode::ReservedBits). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Core\Frame\FrameParser;
 * use KaririCode\WebSocket\Enum\CloseCode;
 * use KaririCode\WebSocket\Exception\ReservedBitsException;
 *
 * $parser = new FrameParser();
 * try {
 *     $parser->parse("\xC1\x80" . "\x00\x00\x00\x00");   // RSV1 set
 * } catch (ReservedBitsException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::ProtocolError);
 * ```
 *
 * References: RFC 6455 §5.2; ADR-001; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ReservedBitsException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::ReservedBits, message: $message);
    }

    public static function withoutExtension(): self
    {
        return new self('The frame sets RSV bits, and no extension was negotiated.');
    }
}
