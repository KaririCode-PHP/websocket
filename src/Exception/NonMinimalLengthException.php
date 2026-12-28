<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: NonMinimalLengthException ─────────────────────────────
// A payload length not in its shortest encoding (code 1806).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client frame encodes its payload length in more bytes than it needs;
 * 1002.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1806
 * (WsCode::NonMinimalLength). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Exception\NonMinimalLengthException;
 *
 * $parser = new FrameParser();
 * try {
 *     $parser->parse("\x81\xFE\x00\x05");   // 5 written in 16 bits
 * } catch (NonMinimalLengthException $e) {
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
final class NonMinimalLengthException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::ProtocolError;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::NonMinimalLength, message: $message);
    }

    public static function encoded(): self
    {
        return new self('The payload length must use the shortest encoding.');
    }
}
