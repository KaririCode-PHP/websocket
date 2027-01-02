# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Changed

- `kariricode/http` 7.0 is accepted beside 6.x. `TlsContext` works as before. With 7.0, a
  `TlsConfiguration` with a pin that is not a SHA-256 digest is refused when it is built
  (`InvalidFingerprintException`, 1769), and a broken answer that `HttpClient` gets inside a
  handler (`UnparsableResponseException`, 1782) is a fault of the server, no longer one of
  the client.

## [6.1.1] — 2027-01-02

### Security

- A client whose socket `stream_select()` cannot watch, numbered 1024 or above
  on most builds, is closed when it connects, without an answer. Before, about
  1,020 open connections made every round of the loop fail: the server used a
  whole CPU, answered nobody, and did not recover when the clients left. No
  authentication was needed. A process that may not open more than 1024 files
  (`ulimit -n`) recovered by itself.

### Fixed

- The server passes the arguments of `onClose()` by position, as those of the
  other callbacks. A handler that names its parameters differently, which PHP
  allows, got a PHP error in `onError()` instead of the call.

### Documentation

- The README, under *Compatibility*, ADR-004 and ADR-007 name what 6.1.0 refuses
  and 6.0.1 accepted as exceptions to the compatibility promise: a client after
  any exception from `onOpen`, a closing client that takes no output for
  `closeTimeout`, and, in a server loop built on `TlsContext`, TLS below 1.2 and
  suites that are not recommended.

## [6.1.0] — 2026-12-28

### Security

- Every exception from `onOpen` ends the connection, and no message of that
  client reaches `onMessage`. An exception that is answered with a message,
  such as a `PermissionDenied`, used to leave the connection open; Close 1008
  now follows the message (ADR-007, amended). The README's "From 6.0" says
  how to keep such a client.
- An exception whose own `clientMessage()` throws no longer stops the server
  for every client: `onError` hears the second error, and only that connection
  closes, with 1011.
- `closeTimeout` also disconnects a client that stops reading before the
  connection has closed; it used to keep its place and its unsent output
  until TCP failed. The time starts again whenever the socket takes output.
  A client that reads very slowly can still be cut off, and with a
  `closeTimeout` of zero or a fraction of a second even a fast one loses the
  end of a large output: the README's "From 6.0" says how to choose the value
  (ADR-004, amended).

### Fixed

- `stop()` called from `onClose` closes every client once. It used to end in
  a `TypeError` when the server was dropping a client or already stopping.
- A large output for a slow client delays the others far less: each partial
  write used to copy everything that was left (ADR-004, amended).

### Added

- `Session::chunk()` and `Session::unsent()`, for an event loop of your own
  that writes a large output in steps.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  Composer installs `kariricode/http` 6.3 and `kariricode/router` 6.0.3 or later with it, the first
  versions for Exception 3.
- The checks of this repository run on KaririCode DevKit 1.15.0, which also
  limits the cognitive complexity of a method to 15. Applications are not
  affected.
- Verify both CI installers against their pinned signed tag, source commit,
  PHAR digest and attestation.
- The tests that expect a refusal are grouped as `fail-closed`, and
  `composer security` runs them.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- `MessageHandler` says that `onClose()` keeps its parameter names: the server
  passes them by name.
- The README opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101).
- Every public type has an example that runs.
- The README and `SECURITY.md` state a limit that already existed: memory is
  bounded for each client only, not for all clients together. They also say
  how to send field errors: a thrown exception does not carry them.
- `SECURITY.md` describes the supply chain of the package.

## [6.0.1] — 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [6.0.0] — 2026-12-18

Conformance with KaririCode Specification 4.8.1: each failure has its own
final class (ADR-008), and an instruction lane keeps the work of each
message (ADR-009). Measuring it found a read of many small frames that cost
time quadratic in its size; the frames of one read are now parsed by
offset. Handshakes, frames, messages, closing and routing behave as before.
The README's "Upgrading from 5.x" maps every 5.x named constructor.

### Changed

- **Breaking:** one final class per code (§8.4, E-073, E-074; ADR-008):
  forty classes, such as `ReservedOpcodeException` (1800),
  `OriginRejectedException` (1830), `TextNotUtf8Exception` (1840) and
  `InvalidLimitException` (1860), built by named constructors that take no
  text from their callers. `FrameException` (with `$closeCode`),
  `HandshakeException` (with `$status`), `InvalidMessageException`,
  `ConnectionException` and `InvalidConfigurationException` become
  interfaces of their codes, so a `catch` of them keeps working;
  `WebSocketException` marks every failure and declares `$errorCode`.
- **Breaking:** the outgoing messages and frames of the wrong form
  (1840–1845) and `WebSocketNormalizer` given something other than a
  connection (1870) are Configuration failures (E-076): the application's
  code fixes them. A handler that throws one still closes its connection
  with 1011.
- **Breaking:** the messages of 1843 and 1851 no longer name the close code
  and the address, which are typed data (`$requested`, `$address`); the
  names in other messages are typed data too (`$limit`, `$timeout`,
  `$origin`, `$subprotocol`, `$header`).
- **Breaking:** requires kariricode/http ^6.0.1 and kariricode/router
  ^6.0.1.
- Tests carry `#[Test]` and no `test` prefix (§19.8). They check the answer
  of every category a handler failure can have (ADR-007), the frame parser
  at an offset, and a read of many frames: 13 mutants escape, against 20 in
  5.0.0.
- Declares KaririCode Specification 4.8.1; the toolchain is kcode 1.9.0.
- The lock moves to kariricode/contract 2.17.1, kariricode/exception 2.2.1,
  kariricode/http 6.0.1 and kariricode/router 6.0.1.

### Added

- An instruction lane (§13.4, E-078; ADR-009): `websocket-messages` gives
  an open session 100 masked text messages, one in ten fragmented, with a
  Ping after every 25th, and a handler answers each with JSON, in the
  `opcache` and `jit` modes, through `composer perf-cachegrind`.
- `FrameParser::parse()` takes an optional offset into the buffer.
- `tests/Conformance/ExceptionShapeTest.php` and `TestNamesTest.php` keep the
  exceptions to §8.4 and the test names to §19.8 on every run;
  `tests/Unit/Exception/NamedConstructorsTest.php` checks the code, the
  family, the message and the data of every named constructor.

### Fixed

- A read that held many small frames cost time quadratic in its size:
  `Session` cut its input after each frame. It now advances an offset and
  cuts once per read (§13.3; ADR-009). 1 MiB of empty Pong frames took
  3.8 s and takes 0.43 s.

## [5.0.0] — 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 4.x | 5.0 |
  |---|---|
  | `KaririCode\WebSocket\Connection\` | `KaririCode\WebSocket\Core\Connection\` |
  | `KaririCode\WebSocket\Frame\` | `KaririCode\WebSocket\Core\Frame\` |
  | `KaririCode\WebSocket\Handshake\` | `KaririCode\WebSocket\Core\Handshake\` |
  | `KaririCode\WebSocket\Message\` | `KaririCode\WebSocket\Core\Message\` |
  | `KaririCode\WebSocket\Server\` | `KaririCode\WebSocket\Core\Server\` |

- The tests mirror the new folders.
- Every method call, static call and `new` with three or more arguments
  in `src/` names them (§30): 41 calls.
- Requires kariricode/http ^5.0, which moved its folders the same way.
- Requires kariricode/router ^5.0, which moved its folders the same way.
- **Breaking for implementations:** a class that implements an interface
  of the package keeps the parameter names the interface declares. The
  package calls `KaririCode\WebSocket\Contract\MessageHandler::onClose()`
  with named arguments (§30), and PHP binds a named argument by the name
  the implementation gives.
- The lock moves to kariricode/contract 2.16.1, kariricode/exception
  2.1.12, kariricode/http 5.0.0 and kariricode/router 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [4.1.0] — 2026-12-12

### Added

- `Message::failure(Failure)`: a kariricode/exception `Failure` as a JSON
  text message, `{"error":{"code","message","reason","errors","retryAfterSeconds"}}`,
  with the category as `code` (ADR-007).

### Changed

- An exception from `onOpen` or `onMessage` is answered by its category,
  as KaririCode Specification ADR-001 decides for WebSocket: a fault the
  client can act on (Validation, Protocol, NotFound, PermissionDenied,
  Conflict, ResourceExhausted, DeadlineExceeded) travels as
  `Message::failure()` and the connection stays open; Unauthenticated
  closes with 1008, Runtime with 1013, and any other fault of the server
  with 1011, as every exception did before. `onError` still hears it first
  and may close the connection itself (ADR-007, ADR-002 amended).
- Requires kariricode/exception `^2.1` (and through it kariricode/contract
  `^2.14.1`).

## [4.0.0] — 2026-11-27

First published release, under the package name kariricode/websocket (the
repository was a placeholder named websocket-handler). The code is the
reviewed 4.0 (kariricode-websocket-v4.0, 2026-03-03), brought to KaririCode
Spec V4.3.3 before publication; the changes below are relative to it.

### Security

- **Unbounded handshake buffer.** The server kept a handshake in memory
  until its blank line arrived, however long it grew. A head is now limited
  to 8192 bytes and refused with 431 (1820, ADR-005).
- **Stream desynchronisation.** The 64-bit length was read with
  `unpack('J')`, so a length with the top bit set became negative, passed
  the size check and threw the parser off the frame boundaries. Such
  lengths are refused (1807), and so are lengths not written in their
  shortest form (1806, ADR-001).
- **One client could stop the server.** An exception from `onOpen` or
  `onMessage` escaped the loop and ended it for every client. It now goes
  to `onError`, and only that connection closes, with 1011 (ADR-002).
- **Client data reflected in responses.** A refused handshake was answered
  with a status line built from the exception message, which repeated the
  client's Origin or Sec-WebSocket-Version. Refusals are now fixed
  responses per status (ADR-005); exception messages are fixed text
  (ADR-003).
- **Repeated handshake fields.** A repeated field replaced the earlier one,
  so a proxy and the server could act on different Host or Origin values.
  Host, Origin, Sec-WebSocket-Key and Sec-WebSocket-Version may now appear
  once (1831); fields without a colon or with control characters are
  refused (1824).
- **Slow consumers.** Output now waits in a per-client buffer instead of
  being written once (see Fixed); a client whose unsent output exceeds
  `maxBufferedOutput` (16 MiB) is disconnected, so it cannot make the
  server hold unlimited memory.

### Fixed

- Frames that arrived in the same read as the handshake were discarded:
  the buffer was emptied after the handshake. They are parsed now.
- A short `fwrite()` lost the rest of the frame, which corrupted the stream
  for that client. Output is written as the socket takes it, across rounds
  (ADR-004).
- The closing handshake (RFC 6455 §7): a client's Close with a code the
  enum did not list, such as 4001 from the application range, was echoed
  and reported as 1000; codes a peer may not send (1005, 1006, 1015), a
  one-byte Close payload and a reason in invalid UTF-8 were accepted; the
  server dropped the TCP
  connection right after its own Close, without waiting for the client's;
  `stop()` cleared the pool without calling `onClose`. Close codes and
  reasons are now validated (1812–1814), the client's code is echoed,
  `onClose` hears the client's code (1005 without one, 1006 when no Close
  arrived), a Close the client does not answer times out after 5 s, and
  `stop()` reports 1001 for every connection.
- `Connection::path()` was always `/`, so routing by path could not work.
  It is the path of the handshake's request target now.
- The handshake accepted a lower-case `get` and request targets with spaces,
  skipped lines without a colon, required no Host, found `Upgrade` in
  `Connection: NotUpgrade` (a substring match) and refused
  `Upgrade: websocket, h2c`. The request line and fields are now parsed
  strictly, Upgrade and Connection are token lists, and Host is required
  (ADR-005).
- Allowed origins compared case by case, so `https://App.example.com` was
  refused for `https://app.example.com`. They now compare without regard to
  case, and a configured origin must be `scheme://host[:port]` (1862).
- UTF-8 was checked with `mb_check_encoding()`, but ext-mbstring was not
  declared. The check now uses PCRE, which every PHP build has.
- `ConnectionPool::broadcast()` caught every `\Throwable`, programming
  errors included; it now skips only a connection that is closing.
- `WebSocketNormalizer::normalize()` relied on `assert()`, which production
  configurations disable; anything other than a connection is refused
  (1870).
- `Integration\TlsContext` imported kariricode/http, which composer.json did
  not require. kariricode/http ^4.0 is a dependency now.
- `CloseCode::tryFromCode()` kept a static map (static state, §18).

### Changed

These break code written against the reviewed 4.0, which was never
published:

- Exceptions: `WebSocketException`, `FrameException` and
  `HandshakeException` (one hierarchy with a close code) are replaced by six
  final classes in kariricode/contract families, with codes 1800–1899 from
  `WsCode` (ADR-003). `FrameException::$closeCode` and
  `HandshakeException::$status` say what the server sent.
- Enums carry their wire values (E-003): `Opcode` and `CloseCode` are backed
  by int (`->value` and `tryFrom()` replace `byteValue()`, `numericCode()`,
  `tryFromByteValue()` and `tryFromCode()`; `CloseCode::isValid()` replaces
  `isSendable()`). `ConnectionState` has Open, Closing and Closed, with
  `canSend()` and `isClosed()`: a connection exists only after its
  handshake.
- `Connection`: `attributes()`, `attribute()` and `putAttribute()` replace
  `metadata()` and `setMetadata()`; `request()`, `subprotocol()` and
  `ping()` are new; `close()` takes `CloseCode|int`.
- `WebSocketConnection` no longer holds a socket; it queues frames that the
  server writes. `writeFrame()`, `socket()`, `disconnect()` and
  `transitionTo()` are gone.
- `WebSocketServer::__construct(MessageHandler, HandshakeNegotiator,
  ServerOptions)`: the limits and timeouts moved to `ServerOptions`.
  `listen()`, `tick()` and `address()` are new.
- `HandshakeNegotiator`: `head()`, `parseRequest(): HandshakeRequest`,
  `negotiate(HandshakeRequest): HandshakeResponse`, `rejection()`;
  `acceptKey()` replaces `computeAcceptKey()`; the constructor takes
  `allowedOrigins`, `subprotocols` and `maxRequestSize`.
- `FrameParser::parse()` returns the frame and the bytes it used.
  `Frame::length()` replaces `payloadLength()`; `Frame::close()` takes
  `CloseCode|int` and validates code and reason; `Frame::continuation()` is
  new.
- `Message` is built by `Message::text()`, which checks UTF-8 (1840), and
  `Message::binary()`; its constructor is private.
- `Server\TlsContext` moved to `Integration\TlsContext`;
  `clientCertificate()` replaces `extractClientCertificate()`, and
  `transportScheme()` is gone.

### Added

- `Server\Session` (one client's protocol state, without a socket),
  `ServerOptions`, `ServerContext` and `Silently` (scoped error handler in
  place of `@`).
- `Frame\ClosePayload`, `Handshake\HandshakeRequest`,
  `Handshake\HandshakeResponse`.
- Limits and timeouts: `maxBufferedOutput`, `closeTimeout`, `readChunk`,
  `maxRequestSize`.
- Configured subprotocols must be tokens (1863).
- A signal that interrupts `stream_select()` makes an empty round, so a
  signal handler can call `stop()`.
- Accepted sockets have TCP_NODELAY, so small frames are not held back by
  Nagle's algorithm.
- Documentation: SPEC-001, ADR-001 to ADR-006, SECURITY.md, CONTRIBUTING.md
  and a quality report.
- Quality gates through KaririCode Devkit (ADR-006), a conformance suite,
  and CI with the actions pinned by commit SHA.

### Removed

- `Handler\AbstractMessageHandler`: implement `Contract\MessageHandler`
  (ADR-002).
- `require-dev`: the toolchain comes from `devkit.php`.

[Unreleased]: https://github.com/KaririCode-PHP/websocket/compare/v6.1.1...HEAD
[6.1.1]: https://github.com/KaririCode-PHP/websocket/compare/v6.1.0...v6.1.1
[6.1.0]: https://github.com/KaririCode-PHP/websocket/compare/v6.0.1...v6.1.0
[6.0.1]: https://github.com/KaririCode-PHP/websocket/compare/v6.0.0...v6.0.1
[6.0.0]: https://github.com/KaririCode-PHP/websocket/compare/v5.0.0...v6.0.0
[5.0.0]: https://github.com/KaririCode-PHP/websocket/compare/v4.1.0...v5.0.0
[4.1.0]: https://github.com/KaririCode-PHP/websocket/compare/v4.0.0...v4.1.0
[4.0.0]: https://github.com/KaririCode-PHP/websocket/releases/tag/v4.0.0
