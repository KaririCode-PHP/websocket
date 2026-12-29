# ADR-007 — Handler Failures by Category

**Status:** Accepted
**Date:** 2026-12-12

## Context

[KaririCode Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md)
classifies a failure once, by its kariricode/contract family, and lets each
protocol encode the category. For WebSocket its decision 5 says: an
application error travels as a message, and the connection closes only when
the connection itself fails: 1008 for authentication, 1013 for overload,
1011 for an internal error.

Until 4.0, an exception from `onOpen` or `onMessage` went to `onError` and
closed the connection with 1011 (ADR-002). A client that sent a message
naming an invoice that does not exist lost its connection, and learnt only
"Internal Error". kariricode/exception 2.1 classifies a Throwable
(`Category::of()`) and gives the text a caller may read (`Failure::of()`).

## Decision

- An exception from `onOpen` or `onMessage` still goes to `onError` first,
  and the loop still goes on. Then `Session` answers it by category:

  | Category | Answer | Connection |
  |---|---|---|
  | Validation, Protocol, NotFound, PermissionDenied, Conflict, ResourceExhausted, DeadlineExceeded | a text message, `Message::failure()` | stays open |
  | Unauthenticated | Close 1008 (Policy Violation) | closes |
  | Runtime | Close 1013 (Try Again Later) | closes |
  | Configuration, ContainerFailure, a Throwable with no family | Close 1011 (Internal Error) | closes |

- `Runtime` is the 503 of the matrix: the service cannot serve now. The
  IANA registry gives 1013 to "a temporary condition, e.g. it is overloaded
  and is casting off some of its clients". `ResourceExhausted` is the
  caller's own quota (429): the client can slow down, so it travels as a
  message with `retryAfterSeconds`, and nothing about the connection failed.
- An `InvalidMessageException` or a `ConnectionException` thrown from a
  handler closes with 1011 whatever its family: the handler built a message
  this package refused, or used a connection that is no longer open. It is
  the application's mistake, not the client's.
- `Message::failure(Failure)` writes the failure as JSON:
  `{"error":{"code":"NOT_FOUND","message":"…","reason":"INV_7210","errors":[{"field":"…","code":"…","message":"…"}],"retryAfterSeconds":30}}`.
  `code` is the category, the same value as GraphQL's `extensions.code`;
  `reason` is the component's code, as in gRPC's `ErrorInfo`; `reason`,
  `errors` and `retryAfterSeconds` appear only when the failure has them.
  The text is the one `Failure` lets a caller read, so a fault of the server
  never reaches the client with its own message; invalid UTF-8 in a text
  becomes U+FFFD, because a text message must be UTF-8.
- `onError` may answer or close the connection itself. If it closes it, no
  message follows.
- kariricode/exception `^2.1`.

## Consequences

- A client that sends a bad or stale request keeps its connection and gets
  a reason it can act on. Clients that took every handler exception for a
  1011 close now receive a message for the faults they can act on.
- An application whose subprotocol has its own error messages (an operation
  id, a type field) catches its exceptions inside `onMessage`; only what
  escapes the handler is answered this way.
- The close codes stay those of RFC 6455 §7.4.1 and the IANA registry; no
  code of the application range (4000–4999) is used.

## Alternatives Considered

- **Keep 1011 for every exception.** Rejected: a missing invoice is not a
  failure of the connection, and the client cannot tell what to correct.
- **Leave the answer to `onError`.** Rejected: a handler with an empty
  `onError` would leave the client without any answer, which is worse than
  the 1011 it gets today.
- **Close with 1013 for `ResourceExhausted` too.** Rejected: one message
  over quota would cost the client its connection, while the delay already
  tells it when to send again.
- **A close code of the application range for each category.** Rejected:
  4000–4999 is for applications, and the reason a client can act on fits in
  a message, not in a 123-byte close reason.

## References

- RFC 6455 §7.4.1 (defined status codes); the IANA WebSocket Close Code
  Number Registry (1012–1014).
- [CloseEvent.code, MDN](https://developer.mozilla.org/docs/Web/API/CloseEvent/code)
  (the descriptions of 1008, 1011 and 1013).
- KaririCode Specification ADR-001, decisions 3 and 5; kariricode/exception
  ADR-005 (`Category`, `Failure`).
- ADR-002 (handlers and closing), ADR-003 (exception families).

## Amendment (6.0.0, 2026-12-18)

ADR-008 makes the failures of `InvalidMessageException` (1840–1845)
Configuration failures, so their family gives the 1011 close by itself and
`Session` drops their special case. A `ConnectionException` thrown from a
handler still closes with 1011 whatever its family. The table above is
unchanged.

## Amendment (6.1.0, 2026-12-28)

Every exception from `onOpen` ends the connection. Until 6.0, one that is
answered with a message left it open, as one from `onMessage` does. But an
application that authorizes in `onOpen` refuses a client there, by a
`PermissionDenied` or a quota that is used up, and the next message of that
client still reached `onMessage`. A connection whose `onOpen` failed was
never opened for the application, so it does not stay open.

| Category of the exception from `onOpen` | Answer |
|---|---|
| Validation, Protocol, NotFound, PermissionDenied, Conflict, ResourceExhausted, DeadlineExceeded | the text message, then Close 1008 (Policy Violation) |
| Unauthenticated | Close 1008 (Policy Violation) |
| Runtime | Close 1013 (Try Again Later) |
| Configuration, ContainerFailure, a Throwable with no family | Close 1011 (Internal Error) |

- `onError` still comes first. When it closes the connection itself, its
  close code stays and no message follows.
- What the client sent with its handshake, or sends before the Close
  arrives, is discarded. `onClose` runs once, after the client's Close or at
  `closeTimeout`, as for any other close by the server.
- An application that wants to keep a client after a failure in `onOpen`
  catches the exception there and sends `Message::failure()` itself.
- The table of the decision still holds for `onMessage`.
- The text of a message may come from the exception itself
  (`ClientSafe::clientMessage()`). When reading it throws, `onError` hears
  that second error too and the connection closes with 1011, from `onOpen` as
  from `onMessage`; the loop goes on.

Rejected: closing only for `PermissionDenied`. A missing room or a used-up
quota refuses the client just as much, and the application would have to know
which exceptions are safe to throw.

## Amendment (6.1.0, 2026-12-28): an exception to the promise

6.0.1 left the connection open after an exception from `onOpen` that is
answered with a message. KaririCode Specification 4.11.0 §32.3 does not allow a
minor version to narrow what it accepts, and makes no exception for security.
The Close 1008 is therefore an exception of this package, and the README names
it under *Compatibility*. It does not wait for 7.0, because until then a client
that the application had refused stayed connected.
