<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ProtocolException;
use KaririCode\WebSocket\Enum\CloseCode;

// ── Exception: FrameTooLargeException ────────────────────────────────
// A frame above the configured limit (code 1805).
// ─────────────────────────────────────────────────────────────────────

/**
 * A client frame declares a payload above the configured frame limit; the
 * server fails the connection with 1009.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Protocol failure, code WS_1805
 * (WsCode::FrameTooLarge). Its private constructor fixes the code; each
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
 * use KaririCode\WebSocket\Exception\FrameTooLargeException;
 *
 * $parser = new FrameParser();
 * try {
 *     $parser->parse("\x82\xFF\x00\x00\x00\x00\x00\x20\x00\x00");   // announces 2 MiB
 * } catch (FrameTooLargeException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->closeCode === CloseCode::MessageTooBig);
 * ```
 *
 * References: RFC 6455 §7.4.1; ADR-001; KaririCode Specification 4.8.1
 * §8.4; ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class FrameTooLargeException extends ProtocolException implements FrameException
{
    /** The close code RFC 6455 §7.4.1 asks the server to send. */
    public private(set) CloseCode $closeCode = CloseCode::MessageTooBig;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::FrameTooLarge, message: $message);
    }

    public static function aboveLimit(): self
    {
        return new self('The frame payload exceeds the configured limit.');
    }
}
