<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: ControlOpcodeInMessageException ───────────────────────
// A control frame given to the message assembler (code 1845).
// ─────────────────────────────────────────────────────────────────────

/**
 * A Close, Ping or Pong frame reaches MessageAssembler, which takes data
 * frames only; the server loop answers control frames itself. The code
 * that builds the message fixes it (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1845
 * (WsCode::ControlOpcodeInMessage). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * InvalidMessageException, so a catch of that name takes it with the other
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
 * use KaririCode\WebSocket\Core\Frame\Frame;
 * use KaririCode\WebSocket\Core\Frame\MessageAssembler;
 * use KaririCode\WebSocket\Exception\ControlOpcodeInMessageException;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * $assembler = new MessageAssembler();
 * try {
 *     $assembler->feed(Frame::ping());
 * } catch (ControlOpcodeInMessageException $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::ControlOpcodeInMessage);
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ControlOpcodeInMessageException extends ConfigurationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::ControlOpcodeInMessage, message: $message);
    }

    public static function forAssembler(): self
    {
        return new self('Close, Ping and Pong frames are not part of a message.');
    }
}
