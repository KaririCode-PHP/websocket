<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: TextNotUtf8Exception ──────────────────────────────────
// An outgoing text message that is not UTF-8 (code 1840).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application builds a text message that is not valid UTF-8; bytes go
 * as a binary message. The code that builds the message fixes it (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-008): a kariricode/contract Configuration failure, code WS_1840
 * (WsCode::TextNotUtf8). Its private constructor fixes the code; each
 * named constructor states one rule. It implements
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
 * use KaririCode\WebSocket\Core\Message\Message;
 * use KaririCode\WebSocket\Exception\TextNotUtf8Exception;
 * use KaririCode\WebSocket\Exception\WsCode;
 *
 * try {
 *     Message::text("\xC3\x28");
 * } catch (TextNotUtf8Exception $e) {
 *     $refused = $e;
 * }
 * assert(isset($refused));
 * assert($refused->errorCode === WsCode::TextNotUtf8);
 * assert(Message::binary("\xC3\x28")->isBinary());
 * ```
 *
 * References: RFC 6455; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-003, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class TextNotUtf8Exception extends ConfigurationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: WsCode::TextNotUtf8, message: $message);
    }

    public static function forMessage(): self
    {
        return new self('A text message must be valid UTF-8; send bytes as a binary message.');
    }
}
