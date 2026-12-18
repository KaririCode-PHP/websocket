<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Exception\CodeBlock;
use KaririCode\WebSocket\Enum\CloseCode;
use KaririCode\WebSocket\Exception\BindFailedException;
use KaririCode\WebSocket\Exception\CloseReasonNotUtf8Exception;
use KaririCode\WebSocket\Exception\CloseReasonTooLongException;
use KaririCode\WebSocket\Exception\ConnectionClosedException;
use KaririCode\WebSocket\Exception\ConnectionException;
use KaririCode\WebSocket\Exception\ControlFrameTooLargeException;
use KaririCode\WebSocket\Exception\ControlOpcodeInMessageException;
use KaririCode\WebSocket\Exception\ControlPayloadTooLargeException;
use KaririCode\WebSocket\Exception\DuplicateHeaderException;
use KaririCode\WebSocket\Exception\FragmentedControlFrameException;
use KaririCode\WebSocket\Exception\FrameException;
use KaririCode\WebSocket\Exception\FrameTooLargeException;
use KaririCode\WebSocket\Exception\HandshakeException;
use KaririCode\WebSocket\Exception\HandshakeTooLargeException;
use KaririCode\WebSocket\Exception\InterleavedDataFrameException;
use KaririCode\WebSocket\Exception\InvalidCloseCodeException;
use KaririCode\WebSocket\Exception\InvalidClosePayloadException;
use KaririCode\WebSocket\Exception\InvalidCloseReasonException;
use KaririCode\WebSocket\Exception\InvalidConfigurationException;
use KaririCode\WebSocket\Exception\InvalidKeyException;
use KaririCode\WebSocket\Exception\InvalidLimitException;
use KaririCode\WebSocket\Exception\InvalidMessageException;
use KaririCode\WebSocket\Exception\InvalidOriginException;
use KaririCode\WebSocket\Exception\InvalidSubprotocolException;
use KaririCode\WebSocket\Exception\InvalidTimeoutException;
use KaririCode\WebSocket\Exception\InvalidUtf8Exception;
use KaririCode\WebSocket\Exception\LengthOutOfRangeException;
use KaririCode\WebSocket\Exception\MalformedHeaderException;
use KaririCode\WebSocket\Exception\MalformedRequestLineException;
use KaririCode\WebSocket\Exception\MessageTooLargeException;
use KaririCode\WebSocket\Exception\MethodNotGetException;
use KaririCode\WebSocket\Exception\MissingConnectionUpgradeException;
use KaririCode\WebSocket\Exception\MissingHostException;
use KaririCode\WebSocket\Exception\MissingUpgradeException;
use KaririCode\WebSocket\Exception\NonMinimalLengthException;
use KaririCode\WebSocket\Exception\OriginRejectedException;
use KaririCode\WebSocket\Exception\ReservedBitsException;
use KaririCode\WebSocket\Exception\ReservedOpcodeException;
use KaririCode\WebSocket\Exception\TextNotUtf8Exception;
use KaririCode\WebSocket\Exception\UnexpectedContinuationException;
use KaririCode\WebSocket\Exception\UnmaskedClientFrameException;
use KaririCode\WebSocket\Exception\UnsendableCloseCodeException;
use KaririCode\WebSocket\Exception\UnsupportedHttpVersionException;
use KaririCode\WebSocket\Exception\UnsupportedRequestException;
use KaririCode\WebSocket\Exception\UnsupportedVersionException;
use KaririCode\WebSocket\Exception\WebSocketException;
use KaririCode\WebSocket\Exception\WsCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(WsCode::class)]
#[CoversClass(BindFailedException::class)]
#[CoversClass(CloseReasonNotUtf8Exception::class)]
#[CoversClass(CloseReasonTooLongException::class)]
#[CoversClass(ConnectionClosedException::class)]
#[CoversClass(ControlFrameTooLargeException::class)]
#[CoversClass(ControlOpcodeInMessageException::class)]
#[CoversClass(ControlPayloadTooLargeException::class)]
#[CoversClass(DuplicateHeaderException::class)]
#[CoversClass(FragmentedControlFrameException::class)]
#[CoversClass(FrameTooLargeException::class)]
#[CoversClass(HandshakeTooLargeException::class)]
#[CoversClass(InterleavedDataFrameException::class)]
#[CoversClass(InvalidCloseCodeException::class)]
#[CoversClass(InvalidClosePayloadException::class)]
#[CoversClass(InvalidCloseReasonException::class)]
#[CoversClass(InvalidKeyException::class)]
#[CoversClass(InvalidLimitException::class)]
#[CoversClass(InvalidOriginException::class)]
#[CoversClass(InvalidSubprotocolException::class)]
#[CoversClass(InvalidTimeoutException::class)]
#[CoversClass(InvalidUtf8Exception::class)]
#[CoversClass(LengthOutOfRangeException::class)]
#[CoversClass(MalformedHeaderException::class)]
#[CoversClass(MalformedRequestLineException::class)]
#[CoversClass(MessageTooLargeException::class)]
#[CoversClass(MethodNotGetException::class)]
#[CoversClass(MissingConnectionUpgradeException::class)]
#[CoversClass(MissingHostException::class)]
#[CoversClass(MissingUpgradeException::class)]
#[CoversClass(NonMinimalLengthException::class)]
#[CoversClass(OriginRejectedException::class)]
#[CoversClass(ReservedBitsException::class)]
#[CoversClass(ReservedOpcodeException::class)]
#[CoversClass(TextNotUtf8Exception::class)]
#[CoversClass(UnexpectedContinuationException::class)]
#[CoversClass(UnmaskedClientFrameException::class)]
#[CoversClass(UnsendableCloseCodeException::class)]
#[CoversClass(UnsupportedHttpVersionException::class)]
#[CoversClass(UnsupportedRequestException::class)]
#[CoversClass(UnsupportedVersionException::class)]
final class ExceptionCatalogueTest extends TestCase
{
    /**
     * @return iterable<string, array{\Closure(): WebSocketException, WsCode, class-string, class-string, string}>
     */
    public static function failures(): iterable
    {
        yield 'ReservedOpcodeException' => [static fn(): WebSocketException => ReservedOpcodeException::inFrame(), WsCode::ReservedOpcode, Protocol::class, FrameException::class, 'The frame uses a reserved opcode.'];
        yield 'ReservedBitsException' => [static fn(): WebSocketException => ReservedBitsException::withoutExtension(), WsCode::ReservedBits, Protocol::class, FrameException::class, 'The frame sets RSV bits, and no'];
        yield 'UnmaskedClientFrameException' => [static fn(): WebSocketException => UnmaskedClientFrameException::fromClient(), WsCode::UnmaskedClientFrame, Protocol::class, FrameException::class, 'A client frame must be masked.'];
        yield 'ControlFrameTooLargeException' => [static fn(): WebSocketException => ControlFrameTooLargeException::above125Bytes(), WsCode::ControlFrameTooLarge, Protocol::class, FrameException::class, 'A control frame carries at most 125'];
        yield 'FragmentedControlFrameException' => [static fn(): WebSocketException => FragmentedControlFrameException::received(), WsCode::FragmentedControlFrame, Protocol::class, FrameException::class, 'A control frame must not be fragmented.'];
        yield 'FrameTooLargeException' => [static fn(): WebSocketException => FrameTooLargeException::aboveLimit(), WsCode::FrameTooLarge, Protocol::class, FrameException::class, 'The frame payload exceeds the'];
        yield 'NonMinimalLengthException' => [static fn(): WebSocketException => NonMinimalLengthException::encoded(), WsCode::NonMinimalLength, Protocol::class, FrameException::class, 'The payload length must use the'];
        yield 'LengthOutOfRangeException' => [static fn(): WebSocketException => LengthOutOfRangeException::highBitSet(), WsCode::LengthOutOfRange, Protocol::class, FrameException::class, 'The most significant bit of a 64-bit'];
        yield 'MessageTooLargeException' => [static fn(): WebSocketException => MessageTooLargeException::aboveLimit(), WsCode::MessageTooLarge, Protocol::class, FrameException::class, 'The message exceeds the configured'];
        yield 'UnexpectedContinuationException' => [static fn(): WebSocketException => UnexpectedContinuationException::withoutMessage(), WsCode::UnexpectedContinuation, Protocol::class, FrameException::class, 'A continuation frame arrived without a'];
        yield 'InterleavedDataFrameException' => [static fn(): WebSocketException => InterleavedDataFrameException::beforeMessageEnded(), WsCode::InterleavedDataFrame, Protocol::class, FrameException::class, 'A new data frame arrived before the'];
        yield 'InvalidUtf8Exception' => [static fn(): WebSocketException => InvalidUtf8Exception::inTextMessage(), WsCode::InvalidUtf8, Protocol::class, FrameException::class, 'A text message must be valid UTF-8.'];
        yield 'InvalidClosePayloadException' => [static fn(): WebSocketException => InvalidClosePayloadException::malformed(), WsCode::InvalidClosePayload, Protocol::class, FrameException::class, 'A Close payload is empty or starts with'];
        yield 'InvalidCloseCodeException' => [static fn(): WebSocketException => InvalidCloseCodeException::notSendableByPeer(), WsCode::InvalidCloseCode, Protocol::class, FrameException::class, 'The Close frame carries a status code a'];
        yield 'InvalidCloseReasonException' => [static fn(): WebSocketException => InvalidCloseReasonException::notUtf8(), WsCode::InvalidCloseReason, Protocol::class, FrameException::class, 'The reason of a Close frame must be'];
        yield 'HandshakeTooLargeException' => [static fn(): WebSocketException => HandshakeTooLargeException::aboveLimit(), WsCode::HandshakeTooLarge, Protocol::class, HandshakeException::class, 'The handshake request head exceeds the'];
        yield 'MalformedRequestLineException' => [static fn(): WebSocketException => MalformedRequestLineException::malformed(), WsCode::MalformedRequestLine, Protocol::class, HandshakeException::class, 'The request line must be "GET", an'];
        yield 'MethodNotGetException' => [static fn(): WebSocketException => MethodNotGetException::forHandshake(), WsCode::MethodNotGet, Protocol::class, HandshakeException::class, 'The handshake method must be GET.'];
        yield 'UnsupportedHttpVersionException' => [static fn(): WebSocketException => UnsupportedHttpVersionException::notHttp11(), WsCode::UnsupportedHttpVersion, Protocol::class, HandshakeException::class, 'The handshake must use HTTP/1.1.'];
        yield 'MalformedHeaderException' => [static fn(): WebSocketException => MalformedHeaderException::breaksGrammar(), WsCode::MalformedHeader, Protocol::class, HandshakeException::class, 'A header field of the handshake breaks'];
        yield 'MissingHostException' => [static fn(): WebSocketException => MissingHostException::inHandshake(), WsCode::MissingHost, Protocol::class, HandshakeException::class, 'The handshake needs a Host header.'];
        yield 'MissingUpgradeException' => [static fn(): WebSocketException => MissingUpgradeException::withoutWebSocket(), WsCode::MissingUpgrade, Protocol::class, HandshakeException::class, 'The Upgrade header must list'];
        yield 'MissingConnectionUpgradeException' => [static fn(): WebSocketException => MissingConnectionUpgradeException::withoutUpgrade(), WsCode::MissingConnectionUpgrade, Protocol::class, HandshakeException::class, 'The Connection header must list'];
        yield 'UnsupportedVersionException' => [static fn(): WebSocketException => UnsupportedVersionException::not13(), WsCode::UnsupportedVersion, Protocol::class, HandshakeException::class, 'Sec-WebSocket-Version must be 13.'];
        yield 'InvalidKeyException' => [static fn(): WebSocketException => InvalidKeyException::not16Bytes(), WsCode::InvalidKey, Protocol::class, HandshakeException::class, 'Sec-WebSocket-Key must be 16 bytes in'];
        yield 'OriginRejectedException' => [static fn(): WebSocketException => OriginRejectedException::notAllowed(), WsCode::OriginRejected, Protocol::class, HandshakeException::class, 'The Origin of the handshake is not'];
        yield 'DuplicateHeaderException' => [static fn(): WebSocketException => DuplicateHeaderException::listedTwice('host'), WsCode::DuplicateHeader, Protocol::class, HandshakeException::class, 'header "host" may appear only once'];
        yield 'TextNotUtf8Exception' => [static fn(): WebSocketException => TextNotUtf8Exception::forMessage(), WsCode::TextNotUtf8, Configuration::class, InvalidMessageException::class, 'A text message must be valid UTF-8;'];
        yield 'CloseReasonTooLongException' => [static fn(): WebSocketException => CloseReasonTooLongException::above123Bytes(), WsCode::CloseReasonTooLong, Configuration::class, InvalidMessageException::class, 'A close reason holds at most 123 bytes.'];
        yield 'CloseReasonNotUtf8Exception' => [static fn(): WebSocketException => CloseReasonNotUtf8Exception::forClose(), WsCode::CloseReasonNotUtf8, Configuration::class, InvalidMessageException::class, 'A close reason must be valid UTF-8.'];
        yield 'UnsendableCloseCodeException' => [static fn(): WebSocketException => UnsendableCloseCodeException::reserved(1005), WsCode::UnsendableCloseCode, Configuration::class, InvalidMessageException::class, 'This close code may not be sent; use'];
        yield 'ControlPayloadTooLargeException' => [static fn(): WebSocketException => ControlPayloadTooLargeException::above125Bytes(), WsCode::ControlPayloadTooLarge, Configuration::class, InvalidMessageException::class, 'A control frame carries at most 125'];
        yield 'ControlOpcodeInMessageException' => [static fn(): WebSocketException => ControlOpcodeInMessageException::forAssembler(), WsCode::ControlOpcodeInMessage, Configuration::class, InvalidMessageException::class, 'Close, Ping and Pong frames are not'];
        yield 'ConnectionClosedException' => [static fn(): WebSocketException => ConnectionClosedException::cannotSend(), WsCode::NotOpen, Runtime::class, ConnectionException::class, 'The connection is closing or closed;'];
        yield 'BindFailedException' => [static fn(): WebSocketException => BindFailedException::onAddress('tcp://0.0.0.0:80'), WsCode::BindFailed, Runtime::class, ConnectionException::class, 'The server could not listen on its'];
        yield 'InvalidLimitException' => [static fn(): WebSocketException => InvalidLimitException::belowOne('maxPayloadSize'), WsCode::NonPositiveLimit, Configuration::class, InvalidConfigurationException::class, '"maxPayloadSize" must be at least 1'];
        yield 'InvalidTimeoutException' => [static fn(): WebSocketException => InvalidTimeoutException::negative('closeTimeout'), WsCode::NegativeTimeout, Configuration::class, InvalidConfigurationException::class, '"closeTimeout" must be zero or more'];
        yield 'InvalidOriginException' => [static fn(): WebSocketException => InvalidOriginException::notSchemeHostPort('null'), WsCode::InvalidOrigin, Configuration::class, InvalidConfigurationException::class, '"null" is not scheme://host[:port]'];
        yield 'InvalidSubprotocolException' => [static fn(): WebSocketException => InvalidSubprotocolException::notAToken('a b'), WsCode::InvalidSubprotocol, Configuration::class, InvalidConfigurationException::class, '"a b" is not an HTTP token'];
        yield 'UnsupportedRequestException' => [static fn(): WebSocketException => UnsupportedRequestException::notAConnection(), WsCode::NotAConnection, Configuration::class, WebSocketException::class, 'WebSocketNormalizer::normalize() needs'];
    }

    /**
     * @param \Closure(): WebSocketException $build
     * @param class-string                   $family
     * @param class-string                   $catch the 5.x name a catch keeps using
     */
    #[Test]
    #[DataProvider('failures')]
    public function eachFailureCarriesItsCodeFamilyAndPrefixedMessage(\Closure $build, WsCode $code, string $family, string $catch, string $message): void
    {
        $failure = $build();

        self::assertInstanceOf($family, $failure);
        self::assertInstanceOf($catch, $failure);
        self::assertSame($code->value, $failure->getCode());
        self::assertSame($code, $failure->errorCode);
        self::assertStringStartsWith('[WS_' . $code->value . '] ', $failure->getMessage());
        self::assertStringContainsString($message, $failure->getMessage());
    }

    #[Test]
    public function everyCodeHasItsClassAndSitsInTheWsBlock(): void
    {
        $used = array_map(static fn(array $row): WsCode => $row[1], iterator_to_array(self::failures()));

        self::assertEqualsCanonicalizing(WsCode::cases(), array_values($used), 'one class per code, no orphan codes');
        self::assertSame('WS', WsCode::prefix());
        self::assertEquals(new CodeBlock(1800, 1899), WsCode::block());

        foreach (WsCode::cases() as $code) {
            self::assertTrue(WsCode::block()->contains($code->value), $code->name);
        }
    }

    #[Test]
    public function frameFailuresCarryTheCloseCodeToSend(): void
    {
        $frames = [
            ReservedOpcodeException::inFrame(),
            FrameTooLargeException::aboveLimit(),
            MessageTooLargeException::aboveLimit(),
            InvalidUtf8Exception::inTextMessage(),
            InvalidCloseReasonException::notUtf8(),
            InvalidCloseCodeException::notSendableByPeer(),
        ];

        self::assertSame(
            [CloseCode::ProtocolError, CloseCode::MessageTooBig, CloseCode::MessageTooBig, CloseCode::InvalidPayload, CloseCode::InvalidPayload, CloseCode::ProtocolError],
            array_map(static fn(FrameException $frame): CloseCode => $frame->closeCode, $frames),
        );
    }

    #[Test]
    public function handshakeFailuresCarryTheStatusToAnswer(): void
    {
        $handshakes = [HandshakeTooLargeException::aboveLimit(), UnsupportedVersionException::not13(), OriginRejectedException::notAllowed(), InvalidKeyException::not16Bytes()];

        self::assertSame([431, 426, 403, 400], array_map(static fn(HandshakeException $handshake): int => $handshake->status, $handshakes));
    }

    #[Test]
    public function quotedIdentifiersCannotBreakTheLogLine(): void
    {
        $message = DuplicateHeaderException::listedTwice("x\r\nInjected: 1")->getMessage();

        self::assertStringNotContainsString("\n", $message);
        self::assertStringContainsString('"x\\r\\nInjected: 1"', $message);
    }

    #[Test]
    public function aFailureKeepsTheValuesOutOfItsMessage(): void
    {
        $close = UnsendableCloseCodeException::reserved(1005);
        $bind = BindFailedException::onAddress('tcp://0.0.0.0:80');

        self::assertSame(1005, $close->requested);
        self::assertStringNotContainsString('1005', $close->getMessage());
        self::assertSame('tcp://0.0.0.0:80', $bind->address);
        self::assertStringNotContainsString('0.0.0.0', $bind->getMessage());
    }
}
