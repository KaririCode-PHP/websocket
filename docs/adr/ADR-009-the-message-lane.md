# ADR-009 — An Instruction Lane for Messages, and Frames Read by Offset

**Status:** Accepted (6.0.0)
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §13.4 (E-078) keeps the speed of a component
on the request path with instruction lanes that Valgrind counts, in the
`opcache` and `jit` modes, against a committed baseline. Every message a
WebSocket server receives crosses this package: the frame parser, the
unmasking, the message assembler and its UTF-8 check, the handler call,
and the frame written back. No lane measured it.

Measuring it showed a cost that grew with the square of the input:
`Session` cut its input buffer after each frame, so one `receive()` that
held many small frames copied the rest of the buffer once per frame. A
client that sent 1 MiB of empty Pong frames (6 bytes each, 174,762 frames)
kept the server busy for 3.8 s; 64 KiB, one read, took 41 ms.

## Decision

- One lane, `websocket-messages` (`tools/quality/lane-messages.php`): a pass
  gives one open `Session` the bytes of 100 masked client text messages,
  built before the passes: nine in ten in one frame, one in ten in two
  fragments, and a Ping after every 25th. Each message is parsed, unmasked,
  assembled and checked as UTF-8; a handler decodes its JSON and answers
  with a JSON text message, which the session frames for the socket.
- The lane runs in the `opcache` and `jit` modes with a tolerance of 1%,
  through `composer perf-cachegrind`, against
  `tools/quality/devkit-instructions.json`. CI does not run Valgrind: the
  quality record states the counts of a local run on the PHP build of the
  baseline, and `composer perf-cachegrind` repeats them.
- `FrameParser::parse()` takes an optional offset, and `Session` advances
  it frame by frame and cuts its input once per `receive()`. The burst of
  1 MiB of Pong frames now takes 0.43 s, and 64 KiB 26 ms: linear in the
  size of the input.

## Consequences

### Positive

- A change that slows the message path by more than 1% fails the lane
  before it ships, under the JIT as under OPcache.
- A client can no longer make one read cost time quadratic in its size.

### Negative

- The lane counts the handler's JSON too; an application that decodes
  another format pays its own costs, which the lane does not see.
- Under the JIT the lane counts more instructions than under OPcache
  (5,847,398 against 3,662,979 per pass on PHP 8.4.28). The lane keeps
  both modes, so a change in either shows.

## Alternatives Considered

- **A lane per step (parser, assembler, writer).** Rejected: one message is
  what a server pays, and the steps are short enough that per-step counts
  would drown in the lane's own loop.
- **A ring buffer in `Session`.** Rejected: an offset into the string and
  one cut per read give the same linear cost with less code.

## References

- KaririCode Specification 4.8.1 §13.3, §13.4; erratum E-078.
- RFC 6455 §5.2, §5.4, §5.5.
- ADR-001; ADR-002; ADR-006.
