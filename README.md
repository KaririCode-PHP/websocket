# KaririCode WebSocket

[![CI](https://github.com/KaririCode-PHP/websocket/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/websocket/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/websocket)](https://packagist.org/packages/kariricode/websocket)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

RFC 6455 WebSocket server with strict frame parsing and handshake, the closing handshake, a connection pool and routing.

A page that must show new data without asking for it again needs a connection
the server can write to. This library is the server side of that connection:
it accepts browsers and any other WebSocket client, checks what they send
against the protocol, and gives your code whole messages. With it you build a
chat with rooms, notifications and live dashboards, progress reports of long
jobs, or a two-way JSON or binary protocol for devices and services.

It runs as one long-lived PHP CLI process on its own event loop, with no
framework, no extension and no other service. Behind a reverse proxy it also
serves `wss://`.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Connections](#connections)
- [Routing](#routing)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Upgrading](#upgrading)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

You write one handler with four methods: a client connected, sent a message,
left, or something failed. The server does the rest: the opening handshake,
the frames, the answers to pings, the closing handshake and the buffering of
slow clients. The handler never sees half a message or a frame that breaks
the protocol.

| You want to … | Use | See |
|---|---|---|
| answer each message of a client | a handler and the server | [Usage](#usage) |
| push an event to every client, or to one room | the connection pool's broadcast with a filter | [Connections](#connections) |
| serve several channels on one port, such as `/chat/{room}` | the kariricode/router bridge | [Routing](#routing) |
| keep other sites from using your visitors' cookies | the list of allowed origins | [Usage](#usage) |
| tell the client what was wrong and keep the connection open | exceptions of the kariricode/exception families, thrown in `onMessage`; for field errors, `Message::failure()` with a validation result | [Connections](#connections) |
| run the protocol in an event loop you already have | a session without a socket | [Features](#features) |

What stays in your application: identifying the user (from a cookie or a
token of the handshake, in `onOpen`), limits on connections and rates, TLS or
the proxy that terminates it, and the supervision of the process.
[kariricode/authenticator](https://github.com/KaririCode-PHP/authenticator)
reads credentials from the handshake, and the kernel of
[kariricode/framework](https://github.com/KaririCode-PHP/framework) can serve
the messages of a connection with its flows; neither is required.

## Features

- **Server and event loop.** One process serves all clients with
  non-blocking sockets. `start()` runs until `stop()`, which says Going Away
  (1001) to every client; `listen()` and `tick()` let your own loop call it
  round by round ([Usage](#usage),
  [ADR-004](docs/adr/ADR-004-event-loop.md)).
- **Handshake and origin policy.** Checks the upgrade request, refuses it
  with a fixed 400, 403, 426 or 431, allows the origins you list, and selects
  the first subprotocol the client offers that you support
  ([ADR-005](docs/adr/ADR-005-handshake-validation.md)).
- **Messages.** Text, always valid UTF-8, or binary, received whole even
  when the client sent it in fragments
  ([ADR-001](docs/adr/ADR-001-frame-protocol.md)).
- **Connections and broadcast.** Each connection has an id, a state, the
  handshake request and your own attributes; the pool finds one by id or
  sends to all that a filter accepts ([Connections](#connections)).
- **Closing.** Both sides of the closing handshake, a timeout for clients
  that do not answer, and the close codes of the IANA registry; `onClose`
  runs once per connection ([Connections](#connections)).
- **Failures by category.** What a handler throws becomes a JSON error
  message or a close code, by its kariricode/exception family
  ([Connections](#connections),
  [ADR-007](docs/adr/ADR-007-handler-failures-by-category.md)).
- **Limits per client.** The size of the handshake, of a frame, of a message
  and of the unsent output, each configurable ([Limits](#limits)).
- **Protocol without a socket.** `Session` takes bytes and gives bytes, so
  another event loop, or a test, can drive it; the frame parser, the frame
  writer, the message assembler and the handshake negotiator also work alone
  ([SPEC-001](docs/spec/SPEC-001-websocket-architecture.md)).
- **Routing.** kariricode/router matches the path of the handshake and gives
  its parameters ([Routing](#routing)).
- **TLS settings for your own loop.** `TlsContext` turns kariricode/http's
  TLS configuration, mutual TLS included, into a stream context and reads the
  client's certificate; it needs ext-openssl. The built-in server speaks
  plain TCP ([Limits](#limits)).
- **Typed errors.** One exception class and one stable code per broken rule,
  with the close code or the HTTP status it causes ([Errors](#errors)).

## Requirements

- PHP ^8.4
- `kariricode/exception`, `kariricode/http` and `kariricode/router`, which
  Composer installs
- ext-openssl, optional, for `Integration\TlsContext`
- ext-pcntl, optional, to stop the server on a signal as the second example
  does

## Installation

```bash
composer require kariricode/websocket
```

## Usage

An echo server and its first client, in one file. It needs no other program:
the script takes a free local port, connects to it and speaks the protocol
byte by byte.

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\WebSocket\Contract\Connection;
use KaririCode\WebSocket\Contract\MessageHandler;
use KaririCode\WebSocket\Core\Message\Message;
use KaririCode\WebSocket\Core\Server\WebSocketServer;

final class EchoHandler implements MessageHandler
{
    public function onOpen(Connection $connection): void {}

    public function onMessage(Connection $connection, Message $message): void
    {
        $connection->send(Message::text('You said: ' . $message->payload));
    }

    public function onClose(Connection $connection, int $code, string $reason): void {}

    public function onError(Connection $connection, \Throwable $error): void
    {
        error_log($error->getMessage());
    }
}

$server = new WebSocketServer(new EchoHandler());
$server->listen('127.0.0.1', 0);   // port 0: any free port
$client = stream_socket_client('tcp://' . $server->address());

// What a browser sends for new WebSocket('ws://localhost/chat'), then the text "Hello", masked:
fwrite($client, "GET /chat HTTP/1.1\r\nHost: localhost\r\nUpgrade: websocket\r\nConnection: Upgrade\r\n"
    . "Sec-WebSocket-Version: 13\r\nSec-WebSocket-Key: " . base64_encode('the sample nonce') . "\r\n\r\n");
fwrite($client, "\x81\x85" . 'mask' . ('Hello' ^ 'maskm'));

for ($round = 0; $round < 5; ++$round) {
    $server->tick();   // accepts the client, reads the message, writes the answer
}

$received = (string) fread($client, 8192);
$server->stop();

assert(str_starts_with($received, 'HTTP/1.1 101 Switching Protocols'));
assert(str_contains($received, 'You said: Hello'));
echo substr($received, strpos($received, "\r\n\r\n") + 6), PHP_EOL;   // You said: Hello
```

A real server runs until it is told to stop, and names the sites that may
connect:

```php
// illustrative — starts a server that runs until SIGTERM; needs ext-pcntl
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Core\Server\WebSocketServer;

$server = new WebSocketServer(new EchoHandler(), new HandshakeNegotiator(allowedOrigins: ['https://app.example.com']));
pcntl_async_signals(true);
pcntl_signal(SIGTERM, static fn() => $server->stop());   // Going Away (1001) to every client
$server->start('0.0.0.0', 8080);
```

A browser-facing server must list its origins: without the list, any site
can open a connection with the user's cookies. With the list, a client that
sends no `Origin` is refused too. `listen()` and `tick()` let an application
drive the loop itself. Call `tick()` continuously, not once for each of your
events: one round writes what the sockets have room for, and a client with more
than `maxBufferedOutput` of unsent output is disconnected.

`onOpen` is the place to identify the user and to refuse one: close the
connection there, or throw. An exception from `onOpen` always ends the
connection, and no message of that client reaches `onMessage`.

## Connections

A handler sees a `Connection`: its id, state, remote address, the handshake
request (`request()->header('cookie')`), the path and the subprotocol.
`send()` and `ping()` queue frames while the connection is open; the server
writes them as the socket takes them. `close($code, $reason)` starts the
closing handshake. Attributes keep application data per connection:

```php
// illustrative — a method of your MessageHandler; $this->connections is $server->connections()
public function onOpen(Connection $connection): void
{
    $connection->putAttribute('user', $this->auth->fromCookie($connection->request()->header('cookie')));
    $this->connections->broadcast(Message::text('someone joined'), static fn(Connection $c): bool => $c !== $connection);
}
```

The server creates the pool, so hand it to the handler once both exist, for
example through a property: `$handler->connections = $server->connections();`.

`onClose` runs once per connection with the client's close code and
reason, 1005 when the client sent none, and 1006 when the connection ended
without a Close. When the server ends the connection, after a protocol error
or in `stop()`, it hears the server's code, such as 1002 or 1001. An exception from `onOpen` or `onMessage` goes to
`onError`, the loop goes on, and the exception's kariricode/contract family
decides the answer (ADR-007):

| Failure | From `onMessage` | From `onOpen` |
|---|---|---|
| Validation, Protocol, NotFound, PermissionDenied, Conflict, ResourceExhausted, DeadlineExceeded | a text message; the connection stays open | the same text message, then Close 1008 |
| Unauthenticated | Close 1008 | Close 1008 |
| Runtime | Close 1013 | Close 1013 |
| Configuration, ContainerFailure, any other Throwable, and a send on a connection that is no longer open | Close 1011 | Close 1011 |

When the `clientMessage()` of an exception throws, `onError` hears that second
error too, and only this connection ends, with Close 1011.

The message is `Message::failure()`, JSON in the shape
`{"error":{"code":"NOT_FOUND","message":"The invoice does not exist.","reason":"INV_7210"}}`;
`retryAfterSeconds` appears when the failure has it, and a fault of the server
never shows its own text. A thrown exception carries no field errors: to send
them in `errors`, call
`$connection->send(Message::failure(Failure::invalid($result)))` with the
`ValidationResult`; `Failure` is `KaririCode\Exception\Failure`. A
subprotocol with its own error messages catches its exceptions inside
`onMessage`.

## Routing

A connection becomes a router request with the pseudo-method `WEBSOCKET`
and the path of its handshake:

```php
// illustrative — the body of onOpen() in your MessageHandler
use KaririCode\Router\Core\RouteRegistry;
use KaririCode\Router\Exception\RouteNotFoundException;
use KaririCode\WebSocket\Enum\CloseCode;
use KaririCode\WebSocket\Integration\WebSocketNormalizer;

$routes = (new RouteRegistry())->route([WebSocketNormalizer::METHOD], '/chat/{room}', 'chat');

// in onOpen():
try {
    $request = (new WebSocketNormalizer())->normalize($connection);
    $match = $routes->match($request->method, $request->uri);
    $connection->putAttribute('room', $match->parameters->get('room'));
} catch (RouteNotFoundException) {
    $connection->close(CloseCode::PolicyViolation, 'unknown path');
}
```

## Limits

| Option | Default | Limits |
|---|---|---|
| `HandshakeNegotiator::$maxRequestSize` | 8192 bytes | the handshake head (431 above it) |
| `ServerOptions::$maxPayloadSize` | 1 MiB | one frame (1009, checked from its header) |
| `ServerOptions::$maxMessageSize` | 10 MiB | one message, all fragments (1009) |
| `ServerOptions::$maxBufferedOutput` | 16 MiB | unsent output per client (disconnected above it) |
| `ServerOptions::$closeTimeout` | 5 s | wait for a closing client that neither answers the Close nor reads |
| `ServerOptions::$selectTimeout` | 0.2 s | longest wait of one round |
| `ServerOptions::$readChunk` | 64 KiB | bytes read per client per round |

- **One process, one thread.** Handlers run inside the loop and must return
  quickly: a slow query delays every client. A broadcast reaches the clients
  of its own process only; between several processes, the application carries
  the message, through Redis or a queue for example
  ([ADR-004](docs/adr/ADR-004-event-loop.md)).
- **Number of clients.** `stream_select()` handles descriptors below
  `FD_SETSIZE` (1024 on common Linux builds). A client whose socket is numbered
  there or above is closed when it connects, without an answer, and the others
  are served. Nothing else in the package limits how many clients connect, or
  how fast: a proxy or the application does.
- **Memory.** The size limits above hold for each client, and there is no
  limit for all clients together. PHP ends the process, and every connection
  with it, when `memory_limit` is reached. A connection can hold almost twice
  `maxBufferedOutput`, because sent bytes are released in large pieces. Choose `maxMessageSize`,
  `maxBufferedOutput`, the number of clients and `memory_limit` together:
  with the defaults and a `memory_limit` of 128M, 13 clients that each send
  most of a 10 MiB message are enough to reach it.
- **No TLS in the server.** `wss://` terminates in a reverse proxy, or in a
  loop of your own built on `Integration\TlsContext`, which turns
  kariricode/http's `TlsConfiguration` into a stream context
  ([ADR-004](docs/adr/ADR-004-event-loop.md)).
- **No keep-alive and no idle timeout.** The server answers pings, but sends
  one only when the application calls `ping()`, and the handler does not see
  the pong. A client that never finishes its handshake, or that disappears
  without closing the TCP connection, keeps its place until a write to it
  fails or a proxy ends the connection.
  `closeTimeout` covers only a connection that is closing: it ends when the
  client neither answers the Close nor takes any output for that long, and
  the unsent output is lost. A socket takes output in steps, when it has room
  for one, so a client that reads too slowly for one step in that time is cut
  off too. Over a loopback connection, as from a proxy on the same machine, a
  step was about 300 KB on Linux: with the default of 5 s, a client that reads
  less than about 60 KB/s loses the rest of a large output.
- **Parameter names of `onClose`.** The server passes its arguments by name,
  so a handler keeps the names `$connection`, `$code` and `$reason`. With
  other names the call fails, and `onError` receives the PHP error instead.
- **Authentication comes after the handshake.** `onOpen` runs once the
  server has accepted the upgrade, so it refuses a user by closing the
  connection or by throwing, not with a 401. The handler is not told of handshakes that
  the server refuses ([ADR-005](docs/adr/ADR-005-handshake-validation.md)).
- **Not implemented.** Extensions such as permessage-deflate
  ([ADR-001](docs/adr/ADR-001-frame-protocol.md)), WebSocket over HTTP/2 or
  HTTP/3, and a WebSocket client.

## Errors

Each code of block 1800–1899 (prefix `WS`) has its own final class, built
only by its named constructors ([ADR-008](docs/adr/ADR-008-one-class-per-failure.md)).
Every one implements `WebSocketException`, which declares `$errorCode`; the
interfaces `FrameException` (1800–1814, with `$closeCode`),
`HandshakeException` (1820–1831, with `$status`), `InvalidMessageException`
(1840–1845), `ConnectionException` (1850, 1851) and
`InvalidConfigurationException` (1860–1863) keep the names of the 5.x
classes, so a `catch` of them keeps working.

| Code | Exception | Interface | Family | Named constructor |
|---|---|---|---|---|
| 1800 | `ReservedOpcodeException` | `FrameException` | Protocol, with the `CloseCode` to send | `inFrame()` |
| 1801 | `ReservedBitsException` | `FrameException` | Protocol, with the `CloseCode` to send | `withoutExtension()` |
| 1802 | `UnmaskedClientFrameException` | `FrameException` | Protocol, with the `CloseCode` to send | `fromClient()` |
| 1803 | `ControlFrameTooLargeException` | `FrameException` | Protocol, with the `CloseCode` to send | `above125Bytes()` |
| 1804 | `FragmentedControlFrameException` | `FrameException` | Protocol, with the `CloseCode` to send | `received()` |
| 1805 | `FrameTooLargeException` | `FrameException` | Protocol, with the `CloseCode` to send | `aboveLimit()` |
| 1806 | `NonMinimalLengthException` | `FrameException` | Protocol, with the `CloseCode` to send | `encoded()` |
| 1807 | `LengthOutOfRangeException` | `FrameException` | Protocol, with the `CloseCode` to send | `highBitSet()` |
| 1808 | `MessageTooLargeException` | `FrameException` | Protocol, with the `CloseCode` to send | `aboveLimit()` |
| 1809 | `UnexpectedContinuationException` | `FrameException` | Protocol, with the `CloseCode` to send | `withoutMessage()` |
| 1810 | `InterleavedDataFrameException` | `FrameException` | Protocol, with the `CloseCode` to send | `beforeMessageEnded()` |
| 1811 | `InvalidUtf8Exception` | `FrameException` | Protocol, with the `CloseCode` to send | `inTextMessage()` |
| 1812 | `InvalidClosePayloadException` | `FrameException` | Protocol, with the `CloseCode` to send | `malformed()` |
| 1813 | `InvalidCloseCodeException` | `FrameException` | Protocol, with the `CloseCode` to send | `notSendableByPeer()` |
| 1814 | `InvalidCloseReasonException` | `FrameException` | Protocol, with the `CloseCode` to send | `notUtf8()` |
| 1820 | `HandshakeTooLargeException` | `HandshakeException` | Protocol, with the HTTP status to answer | `aboveLimit()` |
| 1821 | `MalformedRequestLineException` | `HandshakeException` | Protocol, with the HTTP status to answer | `malformed()` |
| 1822 | `MethodNotGetException` | `HandshakeException` | Protocol, with the HTTP status to answer | `forHandshake()` |
| 1823 | `UnsupportedHttpVersionException` | `HandshakeException` | Protocol, with the HTTP status to answer | `notHttp11()` |
| 1824 | `MalformedHeaderException` | `HandshakeException` | Protocol, with the HTTP status to answer | `breaksGrammar()` |
| 1825 | `MissingHostException` | `HandshakeException` | Protocol, with the HTTP status to answer | `inHandshake()` |
| 1826 | `MissingUpgradeException` | `HandshakeException` | Protocol, with the HTTP status to answer | `withoutWebSocket()` |
| 1827 | `MissingConnectionUpgradeException` | `HandshakeException` | Protocol, with the HTTP status to answer | `withoutUpgrade()` |
| 1828 | `UnsupportedVersionException` | `HandshakeException` | Protocol, with the HTTP status to answer | `not13()` |
| 1829 | `InvalidKeyException` | `HandshakeException` | Protocol, with the HTTP status to answer | `not16Bytes()` |
| 1830 | `OriginRejectedException` | `HandshakeException` | Protocol, with the HTTP status to answer | `notAllowed()` |
| 1831 | `DuplicateHeaderException` | `HandshakeException` | Protocol, with the HTTP status to answer | `listedTwice()` |
| 1840 | `TextNotUtf8Exception` | `InvalidMessageException` | Configuration | `forMessage()` |
| 1841 | `CloseReasonTooLongException` | `InvalidMessageException` | Configuration | `above123Bytes()` |
| 1842 | `CloseReasonNotUtf8Exception` | `InvalidMessageException` | Configuration | `forClose()` |
| 1843 | `UnsendableCloseCodeException` | `InvalidMessageException` | Configuration | `reserved()` |
| 1844 | `ControlPayloadTooLargeException` | `InvalidMessageException` | Configuration | `above125Bytes()` |
| 1845 | `ControlOpcodeInMessageException` | `InvalidMessageException` | Configuration | `forAssembler()` |
| 1850 | `ConnectionClosedException` | `ConnectionException` | Runtime | `cannotSend()` |
| 1851 | `BindFailedException` | `ConnectionException` | Runtime | `onAddress()` |
| 1860 | `InvalidLimitException` | `InvalidConfigurationException` | Configuration | `belowOne()` |
| 1861 | `InvalidTimeoutException` | `InvalidConfigurationException` | Configuration | `negative()` |
| 1862 | `InvalidOriginException` | `InvalidConfigurationException` | Configuration | `notSchemeHostPort()` |
| 1863 | `InvalidSubprotocolException` | `InvalidConfigurationException` | Configuration | `notAToken()` |
| 1870 | `UnsupportedRequestException` | — | Configuration | `notAConnection()` |

Messages name the rule that failed and never repeat a value the client sent;
a refused handshake gets a fixed response. The names of the application's
own limits, timeouts, origins and subprotocols, and the single-valued header
sent twice, are quoted, and are typed data too (`$limit`, `$timeout`,
`$origin`, `$subprotocol`, `$header`); the close code an application tried
to send (`$requested`) and the address a server could not bind (`$address`)
are typed data only.

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | WS 1800–1899 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 70 public types tagged `@api` are covered: within 6.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). Message texts, performance and cache or serialized formats are not part of the promise.

6.1.0 makes three exceptions, for security. [From 6.0](#from-60) says more about the first two:

- Every exception from `onOpen` ends the connection. In 6.0.1, one that is answered with a message, such as a `NotFound` or a `PermissionDenied`, left it open; now Close 1008 follows the message. To keep the client, catch the exception inside `onOpen` ([ADR-007](docs/adr/ADR-007-handler-failures-by-category.md)).
- `closeTimeout` also disconnects a client that takes no output while its connection is closing, and the rest of the output is lost. 6.0.1 kept the connection until TCP failed. Raise `closeTimeout` when your clients read slowly, and give it a few seconds at least ([ADR-004](docs/adr/ADR-004-event-loop.md)).
- A server loop of your own that uses `TlsContext` refuses TLS 1.0 and 1.1 and, over TLS 1.2, a client that has none of the suites of `TlsConfiguration::RECOMMENDED_CIPHERS`. The change comes from kariricode/http 6.3, which Composer installs with 6.1.0; before, PHP and the system decided both. Name other suites with `withCipherList()` ([kariricode/http](https://github.com/KaririCode-PHP/http#upgrading-from-62), [ADR-004](docs/adr/ADR-004-event-loop.md)).

They did not wait for 7.0, because until then a client that `onOpen` had refused stayed connected, one that had stopped reading kept its place in the server, and a `wss://` connection could use a suite that RFC 9325 does not recommend.

## Upgrading

### From 6.0

Every exception from `onOpen` now ends the connection. In 6.0, one that is
answered with a message, such as a `NotFound` or a `PermissionDenied`, left
it open; now Close 1008 (Policy Violation) follows the message. To keep such
a client, catch the exception inside `onOpen` and send the answer yourself:
`$connection->send(Message::failure(Failure::of($e)))`, where `Failure` is
`KaririCode\Exception\Failure`. Exceptions from `onMessage` are answered as
before.

`closeTimeout` now also ends a closing connection whose client has stopped
reading: after 5 s without taking any output, it is disconnected and loses
the rest. Raise `closeTimeout` when your clients pause for longer than that
or read very slowly ([Limits](#limits)). A value of zero or a fraction of a
second, which in 6.0 only skipped the wait for the client's Close, now cuts a
large output even for a fast client: give it a few seconds.

`kariricode/exception` ^3.0 is required, and Composer installs kariricode/http
6.3 and kariricode/router 6.0.3 or later with it. Update them together:
`composer update kariricode/websocket --with-all-dependencies`. Code that uses
`InvalidCodeBlockException`, `InvalidErrorCodeTableException` or
`InvalidFailureException` of kariricode/exception may have to change
([upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30)).

### From 5.x

6.0.0 gives each failure its own final class (ADR-008). The codes keep
their values; the requirement moves to kariricode/http and
kariricode/router 6.0.1.

| 5.x | 6.0 |
|---|---|
| `FrameException::reservedOpcode()`, `reservedBits()`, `unmaskedClientFrame()` | `ReservedOpcodeException::inFrame()`, `ReservedBitsException::withoutExtension()`, `UnmaskedClientFrameException::fromClient()` |
| `FrameException::controlFrameTooLarge()`, `fragmentedControlFrame()`, `frameTooLarge()` | `ControlFrameTooLargeException::above125Bytes()`, `FragmentedControlFrameException::received()`, `FrameTooLargeException::aboveLimit()` |
| `FrameException::nonMinimalLength()`, `lengthOutOfRange()`, `messageTooLarge()` | `NonMinimalLengthException::encoded()`, `LengthOutOfRangeException::highBitSet()`, `MessageTooLargeException::aboveLimit()` |
| `FrameException::unexpectedContinuation()`, `interleavedDataFrame()`, `invalidUtf8()` | `UnexpectedContinuationException::withoutMessage()`, `InterleavedDataFrameException::beforeMessageEnded()`, `InvalidUtf8Exception::inTextMessage()` |
| `FrameException::invalidClosePayload()`, `invalidCloseCode()`, `invalidCloseReason()` | `InvalidClosePayloadException::malformed()`, `InvalidCloseCodeException::notSendableByPeer()`, `InvalidCloseReasonException::notUtf8()` |
| `HandshakeException::tooLarge()`, `malformedRequestLine()`, `methodNotGet()`, `unsupportedHttpVersion()` | `HandshakeTooLargeException::aboveLimit()`, `MalformedRequestLineException::malformed()`, `MethodNotGetException::forHandshake()`, `UnsupportedHttpVersionException::notHttp11()` |
| `HandshakeException::malformedHeader()`, `missingHost()`, `missingUpgrade()`, `missingConnectionUpgrade()` | `MalformedHeaderException::breaksGrammar()`, `MissingHostException::inHandshake()`, `MissingUpgradeException::withoutWebSocket()`, `MissingConnectionUpgradeException::withoutUpgrade()` |
| `HandshakeException::unsupportedVersion()`, `invalidKey()`, `originRejected()`, `duplicateHeader($name)` | `UnsupportedVersionException::not13()`, `InvalidKeyException::not16Bytes()`, `OriginRejectedException::notAllowed()`, `DuplicateHeaderException::listedTwice($header)` |
| `InvalidMessageException::textNotUtf8()`, `closeReasonTooLong()`, `closeReasonNotUtf8()` | `TextNotUtf8Exception::forMessage()`, `CloseReasonTooLongException::above123Bytes()`, `CloseReasonNotUtf8Exception::forClose()` |
| `InvalidMessageException::unsendableCloseCode($code)`, `controlPayloadTooLarge()`, `controlOpcodeInMessage()` | `UnsendableCloseCodeException::reserved($requested)`, `ControlPayloadTooLargeException::above125Bytes()`, `ControlOpcodeInMessageException::forAssembler()` |
| `ConnectionException::notOpen()`, `bindFailed($address)` | `ConnectionClosedException::cannotSend()`, `BindFailedException::onAddress($address)` |
| `InvalidConfigurationException::nonPositiveLimit($name)`, `negativeTimeout($name)` | `InvalidLimitException::belowOne($limit)`, `InvalidTimeoutException::negative($timeout)` |
| `InvalidConfigurationException::invalidOrigin($origin)`, `invalidSubprotocol($subprotocol)` | `InvalidOriginException::notSchemeHostPort($origin)`, `InvalidSubprotocolException::notAToken($subprotocol)` |
| `UnsupportedRequestException::notAConnection()` | unchanged |

- `FrameException`, `HandshakeException`, `InvalidMessageException`,
  `ConnectionException` and `InvalidConfigurationException` are interfaces
  now: a `catch` of them keeps working, and so do `$e->closeCode` and
  `$e->status`.
- The outgoing messages and frames of the wrong form (1840–1845) and
  `WebSocketNormalizer` given something other than a connection (1870) are
  Configuration failures, no longer Validation ones: a `catch` of
  `Validation` no longer takes them. A handler that throws one still closes
  its connection with 1011, as in 5.x.
- The messages of 1843 and 1851 no longer name the close code and the
  address; read `$requested` and `$address`.
- `FrameParser::parse()` takes an optional offset into the buffer
  (ADR-009); a call without it reads the front of the buffer, as before.

## Development

The commands run on [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit):
install once the `kcode` release that `.github/workflows/ci.yml` pins by
version and SHA-256.

```bash
composer install
kcode init          # installs the pinned toolchain into .kcode/
composer check      # style, PHPStan (max), Psalm (1), complexity, tests, mutation
composer security   # composer audit (runtime and toolchain), secret scan, fail-closed tests
composer perf-cachegrind   # the websocket-messages lane against its baseline (Valgrind; ADR-009)
```

## Documentation

| Document | Topic |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-websocket-architecture.md) | architecture and behaviour |
| [ADR-001](docs/adr/ADR-001-frame-protocol.md) | frames, messages, limits |
| [ADR-002](docs/adr/ADR-002-connections-and-handlers.md) | connections, handlers, closing, routing |
| [ADR-003](docs/adr/ADR-003-exception-families-and-code-block.md) | exception families, codes 1800–1899 |
| [ADR-004](docs/adr/ADR-004-event-loop.md) | the event loop |
| [ADR-005](docs/adr/ADR-005-handshake-validation.md) | handshake validation, origins |
| [ADR-006](docs/adr/ADR-006-toolchain-through-kcode.md) | quality gates |
| [ADR-007](docs/adr/ADR-007-handler-failures-by-category.md) | handler failures by category |
| [ADR-008](docs/adr/ADR-008-one-class-per-failure.md) | one final class per failure |
| [ADR-009](docs/adr/ADR-009-the-message-lane.md) | the message lane, frames read by offset |
| [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md) | the gates of Specification 4.11.0, measured |
| [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md) | the gates of Specification 4.8.1, measured |
| [QD-V460-COMPLIANCE](docs/quality/QD-V460-COMPLIANCE.md) | the gates of Specification 4.6.0, measured |
| [Quality report](docs/quality/QD-V433-COMPLIANCE.md) | Spec V4.3.3 gates and deviations |
| [Security policy](SECURITY.md) | reporting, threat model |

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/websocket/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
