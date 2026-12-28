<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Message;

use KaririCode\Exception\Failure;
use KaririCode\WebSocket\Enum\Opcode;
use KaririCode\WebSocket\Exception\InvalidMessageException;
use KaririCode\WebSocket\Exception\TextNotUtf8Exception;

/**
 * A whole WebSocket message, received or to send: text, which RFC 6455
 * requires to be UTF-8, or binary, which may hold any bytes. The named
 * constructors are the only way to build one, so a message always has a
 * data opcode and text is always valid UTF-8. failure() writes a failure
 * the client can act on as a JSON text message, the encoding Session uses
 * for an exception a handler throws (ADR-007).
 *
 * ARFA 1.3: P1 (immutable). Spec V4.3.3: final readonly Value Object.
 *
 * Preconditions: text() takes valid UTF-8 (InvalidMessageException 1840).
 *
 * Thread-safety: immutable; safe to share, also between connections in a
 * broadcast.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\Failure;
 * use KaririCode\WebSocket\Core\Message\Message;
 *
 * assert(Message::text('{"event":"joined"}')->isText());
 * assert(Message::binary("\x89PNG")->isBinary());
 *
 * // What an unexpected error tells the client: the category, not the internal text.
 * $message = Message::failure(Failure::of(new LogicException('password rejected by db-01')));
 * assert(str_contains($message->payload, '"code":"INTERNAL"'));
 * assert(!str_contains($message->payload, 'db-01'));
 * ```
 *
 * References: RFC 6455 §5.6 (data frames), §8.1 (UTF-8); ADR-001,
 * ADR-007; KaririCode Specification ADR-001 (decision 5).
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-5.6
 *
 * @api
 */
final readonly class Message
{
    private function __construct(
        public Opcode $opcode,
        public string $payload,
    ) {}

    public static function text(string $payload): self
    {
        return preg_match('//u', $payload) === 1 ? new self(Opcode::Text, $payload) : throw TextNotUtf8Exception::forMessage();
    }

    public static function binary(string $payload): self
    {
        return new self(Opcode::Binary, $payload);
    }

    /**
     * {"error": {"code", "message", "reason", "errors", "retryAfterSeconds"}}:
     * code is the category, reason the component's code, errors the field
     * errors as {"field", "code", "message"}; the last three appear only
     * when the failure has them. Invalid UTF-8 in a text becomes U+FFFD.
     */
    public static function failure(Failure $failure): self
    {
        $error = ['code' => $failure->category->value, 'message' => $failure->message];

        if ($failure->code !== null) {
            $error['reason'] = $failure->code;
        }

        foreach ($failure->violations as $violation) {
            $error['errors'][] = ['field' => $violation->field, 'code' => $violation->code, 'message' => $violation->message];
        }

        if ($failure->retryAfterSeconds !== null) {
            $error['retryAfterSeconds'] = $failure->retryAfterSeconds;
        }

        return new self(Opcode::Text, json_encode(['error' => $error], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public function isText(): bool
    {
        return $this->opcode === Opcode::Text;
    }

    public function isBinary(): bool
    {
        return $this->opcode === Opcode::Binary;
    }

    public function length(): int
    {
        return strlen($this->payload);
    }
}
