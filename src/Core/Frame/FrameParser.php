<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Core\Frame;

use KaririCode\WebSocket\Enum\Opcode;
use KaririCode\WebSocket\Exception\ControlFrameTooLargeException;
use KaririCode\WebSocket\Exception\FragmentedControlFrameException;
use KaririCode\WebSocket\Exception\FrameTooLargeException;
use KaririCode\WebSocket\Exception\InvalidLimitException;
use KaririCode\WebSocket\Exception\LengthOutOfRangeException;
use KaririCode\WebSocket\Exception\NonMinimalLengthException;
use KaririCode\WebSocket\Exception\ReservedBitsException;
use KaririCode\WebSocket\Exception\ReservedOpcodeException;
use KaririCode\WebSocket\Exception\UnmaskedClientFrameException;

/**
 * Reads one frame from a byte buffer, at its front or at an offset (RFC
 * 6455 §5.2), and says how many bytes it used, or null when the frame is
 * not complete yet. A reader that holds many frames advances the offset
 * instead of cutting the buffer after each frame, so a burst of small
 * frames costs time linear in its size. Every header rule is checked as soon as its bytes are there, before
 * the payload arrives: reserved bits and opcodes, the client mask, control
 * frames that are fragmented or longer than 125 bytes, lengths that are
 * not minimal or have the top bit set, and the payload limit. A client
 * therefore cannot make the server buffer more than the limit it set.
 *
 * ARFA 1.3: P2 (bytes → Frame, the first stage of the read path).
 * Spec V4.3.3: final readonly, no state between calls.
 *
 * Preconditions: $maxPayloadSize ≥ 1 (InvalidLimitException 1860);
 * 0 ≤ $offset ≤ strlen($buffer).
 * $requireMask is true for a server (client frames must be masked); false
 * accepts masked and unmasked frames alike.
 *
 * Thread-safety: stateless; safe to share between connections.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\WebSocket\Core\Frame\FrameParser;
 *
 * $key = "\x11\x22\x33\x44";   // a client masks every frame
 * $wire = "\x81\x85" . $key . FrameParser::applyMask('hello', $key);
 *
 * $parser = new FrameParser(maxPayloadSize: 65536);
 * assert($parser->parse(substr($wire, 0, 4)) === null);   // not complete yet
 *
 * [$frame, $used] = $parser->parse($wire) ?? [null, 0];
 * assert($frame?->payload === 'hello' && $used === strlen($wire));
 * ```
 *
 * References: RFC 6455 §5.1 (masking), §5.2 (base framing, minimal
 * length), §5.3 (masking key), §5.5 (control frames), §10.4 (limits);
 * ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6455#section-5.2
 *
 * @api
 */
final readonly class FrameParser
{
    public function __construct(
        public int $maxPayloadSize = 1_048_576,
        public bool $requireMask = true,
    ) {
        if ($maxPayloadSize < 1) {
            throw InvalidLimitException::belowOne('maxPayloadSize');
        }
    }

    /**
     * @return array{Frame, int}|null the frame and the bytes it used from $offset, or null for more data
     */
    public function parse(string $buffer, int $offset = 0): ?array
    {
        if (strlen($buffer) < $offset + 2) {
            return null;
        }

        $first = ord($buffer[$offset]);
        $second = ord($buffer[$offset + 1]);
        $opcode = $this->opcode($first, $second);
        $header = $this->length(buffer: $buffer, offset: $offset, short: $second & 0x7F);

        if ($header === null) {
            return null;
        }

        [$length, $key] = $header;
        $masked = ($second & 0x80) !== 0;
        $used = $key + ($masked ? 4 : 0) + $length;

        if (strlen($buffer) < $offset + $used) {
            return null;
        }

        $payload = substr($buffer, $offset + $used - $length, $length);
        $payload = $masked ? self::applyMask($payload, substr($buffer, $offset + $key, 4)) : $payload;

        return [new Frame(fin: ($first & 0x80) !== 0, opcode: $opcode, payload: $payload, masked: $masked), $used];
    }

    /**
     * XORs $data with the 4-byte key repeated to its length (RFC 6455
     * §5.3); the same call masks and unmasks.
     */
    public static function applyMask(string $data, string $maskingKey): string
    {
        return $data ^ str_pad('', strlen($data), $maskingKey);
    }

    /** The opcode, after the rules that need only the first two bytes. */
    private function opcode(int $first, int $second): Opcode
    {
        if (($first & 0x70) !== 0) {
            throw ReservedBitsException::withoutExtension();
        }

        $opcode = Opcode::tryFrom($first & 0x0F) ?? throw ReservedOpcodeException::inFrame();

        if ($this->requireMask && ($second & 0x80) === 0) {
            throw UnmaskedClientFrameException::fromClient();
        }

        if ($opcode->isControl() && ($first & 0x80) === 0) {
            throw FragmentedControlFrameException::received();
        }

        return $opcode->isControl() && ($second & 0x7F) > 125 ? throw ControlFrameTooLargeException::above125Bytes() : $opcode;
    }

    /**
     * The payload length and the header bytes before the masking key, or
     * null while the extended length is still missing.
     *
     * @return array{int, int}|null
     */
    private function length(string $buffer, int $offset, int $short): ?array
    {
        $header = match ($short) {
            126 => self::extended(buffer: $buffer, at: $offset + 2, bytes: 2, minimum: 126),
            127 => self::extended(buffer: $buffer, at: $offset + 2, bytes: 8, minimum: 65536),
            default => [$short, 2],
        };

        if ($header !== null && $header[0] > $this->maxPayloadSize) {
            throw FrameTooLargeException::aboveLimit();
        }

        return $header;
    }

    /**
     * A 16- or 64-bit length in network order at $at, which must need its
     * size.
     *
     * @return array{int, int}|null
     */
    private static function extended(string $buffer, int $at, int $bytes, int $minimum): ?array
    {
        if (strlen($buffer) < $at + $bytes) {
            return null;
        }

        if ((ord($buffer[$at]) & 0x80) !== 0 && $bytes === 8) {
            throw LengthOutOfRangeException::highBitSet();
        }

        $length = 0;

        foreach (str_split(substr($buffer, $at, $bytes)) as $byte) {
            $length = ($length << 8) | ord($byte);
        }

        return $length < $minimum ? throw NonMinimalLengthException::encoded() : [$length, 2 + $bytes];
    }
}
