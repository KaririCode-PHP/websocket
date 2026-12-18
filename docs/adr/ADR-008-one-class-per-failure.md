# ADR-008 — One Final Class per Failure

**Status:** Accepted (6.0.0; amends ADR-003 and ADR-007)
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §8.4 (errata E-073 to E-076) settles the
shape of a failure: each failure a component raises is a final class on
the base of its family; its private constructor fixes the code; each
public static named constructor states one rule and takes no text from its
caller. The family follows who can fix the failure: a call the calling code
got wrong is a Configuration failure (E-076).

kariricode/websocket 5.0.0 kept six classes for forty codes (ADR-003).
`FrameException` carried fifteen codes, `HandshakeException` twelve and
`InvalidMessageException` six. Two blocks sat in a family that does not
name who fixes them: the frames and messages the application builds
(1840–1845) and `WebSocketNormalizer` given something other than a
connection (1870) were Validation failures, although no client sends them:
the application's own code builds the message or makes the call. `Session`
already closed with 1011 for an `InvalidMessageException`, "whatever its
family says" (ADR-007).

## Decision

- **One final class per code.** Forty final classes, one per `WsCode`
  case, each with a private constructor that fixes its code, such as
  `ReservedOpcodeException` (1800), `OriginRejectedException` (1830),
  `TextNotUtf8Exception` (1840) and `InvalidLimitException` (1860).
  `UnsupportedRequestException` (1870) keeps its name. The README lists
  every class with its named constructors.
- **The 5.x names stay as interfaces.** `FrameException` (1800–1814),
  `HandshakeException` (1820–1831), `InvalidMessageException`
  (1840–1845), `ConnectionException` (1850, 1851) and
  `InvalidConfigurationException` (1860–1863) become interfaces of their
  codes, so a `catch` of them keeps working. `FrameException` declares
  `$closeCode` and `HandshakeException` declares `$status`, so
  `$e->closeCode` and `$e->status` keep working too. A new marker,
  `WebSocketException`, takes every failure of the package and declares
  `$errorCode`.
- **Families by who fixes the failure (E-076).** The outgoing messages and
  frames of the wrong form (1840–1845) and `WebSocketNormalizer` given
  something other than a connection (1870) become Configuration failures:
  the code of the application fixes them. `Session` no longer needs a rule
  of its own for `InvalidMessageException`: the family gives the 1011 close
  of ADR-007. The frames and handshakes a client sends stay Protocol
  failures; a send on a closed connection and a server that cannot bind
  stay Runtime failures, and `ConnectionException` keeps its 1011 rule.
- **No text from callers.** Messages are fixed. The names in them come from
  the package or the application's configuration, quoted: a limit, a
  timeout, an allowed origin, a subprotocol, one of the four single-valued
  headers. They are typed data too (`$limit`, `$timeout`, `$origin`,
  `$subprotocol`, `$header`). The close code an application tried to send
  (`$requested`) and the address a server could not bind (`$address`) are
  typed data only, like the listen address of kariricode/runtime.

## Consequences

### Positive

- A handler reads the class, or catches an interface as before; each rule
  has one wording, written once in its class.
- The family of every failure says who must act, so `Category::of()` and
  `Failure::of()` give the right answer without a special case.

### Negative

- A major release: the named constructors change, and a `catch` of
  `Validation` no longer takes 1840–1845 or 1870. The README's "Upgrading
  from 5.x" maps every 5.x named constructor.
- The messages of 1843 and 1851 no longer name the close code and the
  address; a log that needs them reads `$requested` and `$address`.

## Alternatives Considered

- **Keep the six classes.** Rejected: §8.4 gives each code its class.
- **Keep 1840–1845 Validation failures.** Rejected: no client can fix a
  message the server builds, and `Failure::of()` would describe it as the
  client's mistake.

## References

- KaririCode Specification 4.8.1 §8.4; errata E-047, E-073 to E-076.
- ADR-003; ADR-007.
