# ADR-004 — The Event Loop: Sessions without Sockets, Buffered Output, Limits and Timeouts

**Status:** Accepted
**Date:** 2026-11-27

## Context

The reviewed 4.0 put the whole server in one class. It found the
connection for a readable socket by walking the pool, waited for the end of
the handshake without a size limit, emptied the read buffer after the
handshake (frames sent with it were lost), wrote with one `fwrite()` whose
short count it ignored, silenced socket calls with `@`, and let an
exception from `onMessage` escape the loop and stop the server.

## Decision

- `Server\Session` holds one client's protocol state and no socket: bytes
  in (`receive()`), bytes out (`pending()`, `written()`), the handshake,
  the frame parser and the message assembler. It is tested without
  sockets.
- `WebSocketServer` owns the sockets. Each round of `tick()` waits in
  `stream_select()` for up to `selectTimeout` (0.2 s), accepts new clients,
  reads up to `readChunk` (64 KiB) from each readable socket, writes as much
  pending output as each writable socket takes, and closes what is over.
  Clients are kept in a map by resource id. Accepted sockets have
  TCP_NODELAY: frames are written whole, so Nagle's algorithm would only
  delay them.
- Output is buffered per session; a short write keeps the rest for the next
  round, so no frame is lost or interleaved. A client whose unsent output
  exceeds `maxBufferedOutput` (16 MiB) is disconnected and reported as 1006:
  a client that stops reading cannot make the server hold unlimited memory,
  nor delay the others.
- After the handshake, the bytes left in the buffer are parsed as frames
  right away.
- A client that does not answer the server's Close within `closeTimeout`
  (5 s) is disconnected.
- Socket calls run through `Silently::run()`, which scopes an error handler
  instead of using `@`; the code acts on the return value. A signal that
  interrupts `stream_select()` makes an empty round, so a signal handler can
  call `stop()` (with `pcntl_async_signals(true)`).
- `stop()` sends Going Away (1001) to every open connection, writes what
  each socket takes at once, closes every socket and ends the loop of
  `start()`. `listen()` and `tick()` let a caller drive the loop.
- `ServerOptions` holds the limits and timeouts and validates them (1860,
  1861).

## Consequences

- Every protocol rule is tested against a session, and the loop against
  real loopback sockets.
- One process, one thread: handlers must return quickly. `stream_select()`
  handles descriptors below `FD_SETSIZE` (1024 on common Linux builds);
  beyond a few hundred connections per process, an event-loop extension or
  another runtime fits better.
- The loop speaks plain TCP. TLS (wss://) terminates in a reverse proxy, or
  in a caller's own loop built on `Integration\TlsContext`.

## Alternatives Considered

- **Keep one server class.** Rejected: the protocol could only be tested
  through sockets.
- **Write synchronously in `send()`.** Rejected: a slow client would block
  every other client.
- **An event-loop library dependency (ReactPHP, Amp).** Rejected for 4.0:
  the package stays dependency-free beyond the ecosystem; `Session` keeps
  the protocol independent of the loop, so another loop can drive it.
- **TLS in the loop.** Deferred: non-blocking TLS handshakes need their own
  state machine.

## References

- RFC 6455 §4.2, §7.1.1 (the server closes the TCP connection first),
  §10.4 (limits).
- PHP manual, `stream_select()`, `stream_socket_server()`,
  `pcntl_async_signals()`.
- https://www.php.net/manual/en/function.stream-select.php

## Amendment (6.1.0, 2026-12-28)

`closeTimeout` covers every connection that is closing, whoever closed it,
and a refused handshake. Until 6.0 it ended only the wait for the client's
Close: a session with unsent output stayed until the socket took all of it,
so a client that stopped reading before the Close kept its place, with up to
`maxBufferedOutput` in memory.

- The wait starts again each time the socket takes some output. A client that
  neither answers nor reads for `closeTimeout` is disconnected and its unsent
  output is dropped.
- A socket takes output in steps, when it has room for one: about 300 KB over
  loopback on Linux. A client that needs longer than `closeTimeout` to read one
  step, less than about 60 KB/s with the default, is cut off too. The server
  cannot tell it from a client that stopped; the README says so.
- Rejected: a fixed limit from the Close on. It would cut a large message for
  a slow client that is still reading it. Such a client can hold the
  connection longer, but no new output is queued after a Close, so what it
  holds only shrinks.

A round writes to each socket in steps of 256 KiB, through the new
`Session::chunk()` and `unsent()`, while `stream_select()` reports room for
more. Before, each partial write copied all the output that was left, so a
large output for a slow reader cost time quadratic in its size and delayed the
other clients. Rejected: one step per round. A loop of the application that
calls `tick()` once per event would pile up output for a client that reads at
full speed, and disconnect it. Rejected too: writing until the socket is full.
It then takes nothing more until about 950 KB have left (loopback, Linux), so
`closeTimeout` would cut off clients that read less than about 190 KB/s.
Written in steps of 64 KiB, 16 MiB
took 2.1 s of copying and now takes 0.2 s (PHP 8.4.21). `Session` keeps
the position it has written to and cuts its buffer when half of it has left,
so it may hold as many bytes that were already sent as it still has to send.
`pending()` still returns the whole rest, for a caller's own loop.

## Amendment (6.1.0, 2026-12-28): exceptions to the promise

6.1.0 refuses two kinds of clients that 6.0.1 served:

- A closing client that takes no output for `closeTimeout` is disconnected.
  6.0.1 kept it until TCP failed. A `closeTimeout` of zero or of a fraction of a
  second, which lost no output there, now needs a few seconds.
- 6.1.0 needs kariricode/http 6.3, the first version for kariricode/exception 3.
  Its `TlsConfiguration` gives `Integration\TlsContext` TLS 1.2 as the minimum
  and, over TLS 1.2, the suites of `RECOMMENDED_CIPHERS`. Before, PHP and the
  system decided both. `withCipherList()` names other suites.

KaririCode Specification 4.11.0 §32.3 does not allow a minor version to narrow
what it accepts, and makes no exception for security. Both are therefore
exceptions of this package, and the README names them under *Compatibility*.
They do not wait for 7.0, because until then a client that had stopped reading
kept its place and its unsent output in the server, and a `wss://` connection
could use a suite that RFC 9325 does not recommend.

## Amendment (2027-01-01): a socket that select cannot watch

One descriptor numbered `FD_SETSIZE` or above makes `stream_select()` fail for
all of them. The loop read that failure as a round interrupted by a signal, so
from then on it served nobody and never saw a client leave. `accept()` now asks
`stream_select()` about each new socket, with a wait of 0 s, and closes one it
cannot watch; kariricode/eventloop 6.1.0 refuses such a stream in the same way.
The client gets no HTTP answer: the handshake has not been read yet.
