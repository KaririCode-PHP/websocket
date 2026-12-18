<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\WebSocket\Exception\BindFailedException;
use KaririCode\WebSocket\Exception\CloseReasonNotUtf8Exception;
use KaririCode\WebSocket\Exception\CloseReasonTooLongException;
use KaririCode\WebSocket\Exception\ConnectionClosedException;
use KaririCode\WebSocket\Exception\ControlFrameTooLargeException;
use KaririCode\WebSocket\Exception\ControlOpcodeInMessageException;
use KaririCode\WebSocket\Exception\ControlPayloadTooLargeException;
use KaririCode\WebSocket\Exception\DuplicateHeaderException;
use KaririCode\WebSocket\Exception\FragmentedControlFrameException;
use KaririCode\WebSocket\Exception\FrameTooLargeException;
use KaririCode\WebSocket\Exception\HandshakeTooLargeException;
use KaririCode\WebSocket\Exception\InterleavedDataFrameException;
use KaririCode\WebSocket\Exception\InvalidCloseCodeException;
use KaririCode\WebSocket\Exception\InvalidClosePayloadException;
use KaririCode\WebSocket\Exception\InvalidCloseReasonException;
use KaririCode\WebSocket\Exception\InvalidKeyException;
use KaririCode\WebSocket\Exception\InvalidLimitException;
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
use ReflectionProperty;

/**
 * Each named constructor of each final exception: its code, its family,
 * its message and its typed data (KaririCode Specification 4.8.1 §8.4,
 * ADR-008). A message states the rule and repeats no value it was given
 * (E-047).
 */
#[CoversClass(ReservedOpcodeException::class)]
#[CoversClass(ReservedBitsException::class)]
#[CoversClass(UnmaskedClientFrameException::class)]
#[CoversClass(ControlFrameTooLargeException::class)]
#[CoversClass(FragmentedControlFrameException::class)]
#[CoversClass(FrameTooLargeException::class)]
#[CoversClass(NonMinimalLengthException::class)]
#[CoversClass(LengthOutOfRangeException::class)]
#[CoversClass(MessageTooLargeException::class)]
#[CoversClass(UnexpectedContinuationException::class)]
#[CoversClass(InterleavedDataFrameException::class)]
#[CoversClass(InvalidUtf8Exception::class)]
#[CoversClass(InvalidClosePayloadException::class)]
#[CoversClass(InvalidCloseCodeException::class)]
#[CoversClass(InvalidCloseReasonException::class)]
#[CoversClass(HandshakeTooLargeException::class)]
#[CoversClass(MalformedRequestLineException::class)]
#[CoversClass(MethodNotGetException::class)]
#[CoversClass(UnsupportedHttpVersionException::class)]
#[CoversClass(MalformedHeaderException::class)]
#[CoversClass(MissingHostException::class)]
#[CoversClass(MissingUpgradeException::class)]
#[CoversClass(MissingConnectionUpgradeException::class)]
#[CoversClass(UnsupportedVersionException::class)]
#[CoversClass(InvalidKeyException::class)]
#[CoversClass(OriginRejectedException::class)]
#[CoversClass(DuplicateHeaderException::class)]
#[CoversClass(TextNotUtf8Exception::class)]
#[CoversClass(CloseReasonTooLongException::class)]
#[CoversClass(CloseReasonNotUtf8Exception::class)]
#[CoversClass(UnsendableCloseCodeException::class)]
#[CoversClass(ControlPayloadTooLargeException::class)]
#[CoversClass(ControlOpcodeInMessageException::class)]
#[CoversClass(ConnectionClosedException::class)]
#[CoversClass(BindFailedException::class)]
#[CoversClass(InvalidLimitException::class)]
#[CoversClass(InvalidTimeoutException::class)]
#[CoversClass(InvalidOriginException::class)]
#[CoversClass(InvalidSubprotocolException::class)]
#[CoversClass(UnsupportedRequestException::class)]
#[CoversClass(WsCode::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): WebSocketException, WsCode, class-string, string, array<string, mixed>}> */
    public static function constructors(): iterable
    {
        yield 'ReservedOpcodeException::inFrame' => [static fn(): WebSocketException => ReservedOpcodeException::inFrame(), WsCode::ReservedOpcode, Protocol::class, '[WS_1800] The frame uses a reserved opcode.', []];
        yield 'ReservedBitsException::withoutExtension' => [static fn(): WebSocketException => ReservedBitsException::withoutExtension(), WsCode::ReservedBits, Protocol::class, '[WS_1801] The frame sets RSV bits, and no extension was negotiated.', []];
        yield 'UnmaskedClientFrameException::fromClient' => [static fn(): WebSocketException => UnmaskedClientFrameException::fromClient(), WsCode::UnmaskedClientFrame, Protocol::class, '[WS_1802] A client frame must be masked.', []];
        yield 'ControlFrameTooLargeException::above125Bytes' => [static fn(): WebSocketException => ControlFrameTooLargeException::above125Bytes(), WsCode::ControlFrameTooLarge, Protocol::class, '[WS_1803] A control frame carries at most 125 bytes.', []];
        yield 'FragmentedControlFrameException::received' => [static fn(): WebSocketException => FragmentedControlFrameException::received(), WsCode::FragmentedControlFrame, Protocol::class, '[WS_1804] A control frame must not be fragmented.', []];
        yield 'FrameTooLargeException::aboveLimit' => [static fn(): WebSocketException => FrameTooLargeException::aboveLimit(), WsCode::FrameTooLarge, Protocol::class, '[WS_1805] The frame payload exceeds the configured limit.', []];
        yield 'NonMinimalLengthException::encoded' => [static fn(): WebSocketException => NonMinimalLengthException::encoded(), WsCode::NonMinimalLength, Protocol::class, '[WS_1806] The payload length must use the shortest encoding.', []];
        yield 'LengthOutOfRangeException::highBitSet' => [static fn(): WebSocketException => LengthOutOfRangeException::highBitSet(), WsCode::LengthOutOfRange, Protocol::class, '[WS_1807] The most significant bit of a 64-bit payload length must be 0.', []];
        yield 'MessageTooLargeException::aboveLimit' => [static fn(): WebSocketException => MessageTooLargeException::aboveLimit(), WsCode::MessageTooLarge, Protocol::class, '[WS_1808] The message exceeds the configured limit.', []];
        yield 'UnexpectedContinuationException::withoutMessage' => [static fn(): WebSocketException => UnexpectedContinuationException::withoutMessage(), WsCode::UnexpectedContinuation, Protocol::class, '[WS_1809] A continuation frame arrived without a message to continue.', []];
        yield 'InterleavedDataFrameException::beforeMessageEnded' => [static fn(): WebSocketException => InterleavedDataFrameException::beforeMessageEnded(), WsCode::InterleavedDataFrame, Protocol::class, '[WS_1810] A new data frame arrived before the fragmented message ended.', []];
        yield 'InvalidUtf8Exception::inTextMessage' => [static fn(): WebSocketException => InvalidUtf8Exception::inTextMessage(), WsCode::InvalidUtf8, Protocol::class, '[WS_1811] A text message must be valid UTF-8.', []];
        yield 'InvalidClosePayloadException::malformed' => [static fn(): WebSocketException => InvalidClosePayloadException::malformed(), WsCode::InvalidClosePayload, Protocol::class, '[WS_1812] A Close payload is empty or starts with a 2-byte status code.', []];
        yield 'InvalidCloseCodeException::notSendableByPeer' => [static fn(): WebSocketException => InvalidCloseCodeException::notSendableByPeer(), WsCode::InvalidCloseCode, Protocol::class, '[WS_1813] The Close frame carries a status code a peer may not send.', []];
        yield 'InvalidCloseReasonException::notUtf8' => [static fn(): WebSocketException => InvalidCloseReasonException::notUtf8(), WsCode::InvalidCloseReason, Protocol::class, '[WS_1814] The reason of a Close frame must be valid UTF-8.', []];
        yield 'HandshakeTooLargeException::aboveLimit' => [static fn(): WebSocketException => HandshakeTooLargeException::aboveLimit(), WsCode::HandshakeTooLarge, Protocol::class, '[WS_1820] The handshake request head exceeds the configured limit.', []];
        yield 'MalformedRequestLineException::malformed' => [static fn(): WebSocketException => MalformedRequestLineException::malformed(), WsCode::MalformedRequestLine, Protocol::class, '[WS_1821] The request line must be "GET", an origin-form target and "HTTP/1.1".', []];
        yield 'MethodNotGetException::forHandshake' => [static fn(): WebSocketException => MethodNotGetException::forHandshake(), WsCode::MethodNotGet, Protocol::class, '[WS_1822] The handshake method must be GET.', []];
        yield 'UnsupportedHttpVersionException::notHttp11' => [static fn(): WebSocketException => UnsupportedHttpVersionException::notHttp11(), WsCode::UnsupportedHttpVersion, Protocol::class, '[WS_1823] The handshake must use HTTP/1.1.', []];
        yield 'MalformedHeaderException::breaksGrammar' => [static fn(): WebSocketException => MalformedHeaderException::breaksGrammar(), WsCode::MalformedHeader, Protocol::class, '[WS_1824] A header field of the handshake breaks the HTTP grammar.', []];
        yield 'MissingHostException::inHandshake' => [static fn(): WebSocketException => MissingHostException::inHandshake(), WsCode::MissingHost, Protocol::class, '[WS_1825] The handshake needs a Host header.', []];
        yield 'MissingUpgradeException::withoutWebSocket' => [static fn(): WebSocketException => MissingUpgradeException::withoutWebSocket(), WsCode::MissingUpgrade, Protocol::class, '[WS_1826] The Upgrade header must list "websocket".', []];
        yield 'MissingConnectionUpgradeException::withoutUpgrade' => [static fn(): WebSocketException => MissingConnectionUpgradeException::withoutUpgrade(), WsCode::MissingConnectionUpgrade, Protocol::class, '[WS_1827] The Connection header must list "Upgrade".', []];
        yield 'UnsupportedVersionException::not13' => [static fn(): WebSocketException => UnsupportedVersionException::not13(), WsCode::UnsupportedVersion, Protocol::class, '[WS_1828] Sec-WebSocket-Version must be 13.', []];
        yield 'InvalidKeyException::not16Bytes' => [static fn(): WebSocketException => InvalidKeyException::not16Bytes(), WsCode::InvalidKey, Protocol::class, '[WS_1829] Sec-WebSocket-Key must be 16 bytes in base64.', []];
        yield 'OriginRejectedException::notAllowed' => [static fn(): WebSocketException => OriginRejectedException::notAllowed(), WsCode::OriginRejected, Protocol::class, '[WS_1830] The Origin of the handshake is not allowed.', []];
        yield 'DuplicateHeaderException::listedTwice' => [static fn(): WebSocketException => DuplicateHeaderException::listedTwice(header: 'host'), WsCode::DuplicateHeader, Protocol::class, '[WS_1831] The header "host" may appear only once.', ['header' => 'host']];
        yield 'TextNotUtf8Exception::forMessage' => [static fn(): WebSocketException => TextNotUtf8Exception::forMessage(), WsCode::TextNotUtf8, Configuration::class, '[WS_1840] A text message must be valid UTF-8; send bytes as a binary message.', []];
        yield 'CloseReasonTooLongException::above123Bytes' => [static fn(): WebSocketException => CloseReasonTooLongException::above123Bytes(), WsCode::CloseReasonTooLong, Configuration::class, '[WS_1841] A close reason holds at most 123 bytes.', []];
        yield 'CloseReasonNotUtf8Exception::forClose' => [static fn(): WebSocketException => CloseReasonNotUtf8Exception::forClose(), WsCode::CloseReasonNotUtf8, Configuration::class, '[WS_1842] A close reason must be valid UTF-8.', []];
        yield 'UnsendableCloseCodeException::reserved' => [static fn(): WebSocketException => UnsendableCloseCodeException::reserved(requested: 1005), WsCode::UnsendableCloseCode, Configuration::class, '[WS_1843] This close code may not be sent; use 1000-1003, 1007-1014 or 3000-4999.', ['requested' => 1005]];
        yield 'ControlPayloadTooLargeException::above125Bytes' => [static fn(): WebSocketException => ControlPayloadTooLargeException::above125Bytes(), WsCode::ControlPayloadTooLarge, Configuration::class, '[WS_1844] A control frame carries at most 125 bytes and cannot be fragmented.', []];
        yield 'ControlOpcodeInMessageException::forAssembler' => [static fn(): WebSocketException => ControlOpcodeInMessageException::forAssembler(), WsCode::ControlOpcodeInMessage, Configuration::class, '[WS_1845] Close, Ping and Pong frames are not part of a message.', []];
        yield 'ConnectionClosedException::cannotSend' => [static fn(): WebSocketException => ConnectionClosedException::cannotSend(), WsCode::NotOpen, Runtime::class, '[WS_1850] The connection is closing or closed; nothing more can be sent.', []];
        yield 'BindFailedException::onAddress' => [static fn(): WebSocketException => BindFailedException::onAddress(address: 'tcp://0.0.0.0:80'), WsCode::BindFailed, Runtime::class, '[WS_1851] The server could not listen on its address; the port is taken or may not be bound.', ['address' => 'tcp://0.0.0.0:80']];
        yield 'InvalidLimitException::belowOne' => [static fn(): WebSocketException => InvalidLimitException::belowOne(limit: 'maxPayloadSize'), WsCode::NonPositiveLimit, Configuration::class, '[WS_1860] The limit "maxPayloadSize" must be at least 1.', ['limit' => 'maxPayloadSize']];
        yield 'InvalidTimeoutException::negative' => [static fn(): WebSocketException => InvalidTimeoutException::negative(timeout: 'closeTimeout'), WsCode::NegativeTimeout, Configuration::class, '[WS_1861] The timeout "closeTimeout" must be zero or more seconds.', ['timeout' => 'closeTimeout']];
        yield 'InvalidOriginException::notSchemeHostPort' => [static fn(): WebSocketException => InvalidOriginException::notSchemeHostPort(origin: 'null'), WsCode::InvalidOrigin, Configuration::class, '[WS_1862] The allowed origin "null" is not scheme://host[:port].', ['origin' => 'null']];
        yield 'InvalidSubprotocolException::notAToken' => [static fn(): WebSocketException => InvalidSubprotocolException::notAToken(subprotocol: 'a b'), WsCode::InvalidSubprotocol, Configuration::class, '[WS_1863] The subprotocol "a b" is not an HTTP token.', ['subprotocol' => 'a b']];
        yield 'UnsupportedRequestException::notAConnection' => [static fn(): WebSocketException => UnsupportedRequestException::notAConnection(), WsCode::NotAConnection, Configuration::class, '[WS_1870] WebSocketNormalizer::normalize() needs a WebSocket connection; call canNormalize() first.', []];
    }

    /**
     * @param \Closure(): WebSocketException $build
     * @param class-string $family
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('constructors')]
    public function eachNamedConstructorCarriesItsCodeFamilyMessageAndData(\Closure $build, WsCode $code, string $family, string $message, array $data): void
    {
        $exception = $build();

        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, (new ReflectionProperty($exception, $property))->getValue($exception), $property);
        }
    }
}
