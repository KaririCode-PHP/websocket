# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 6.x | yes |
| < 6.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/websocket/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The server reads bytes an untrusted client chose, keeps state for every
client in one process, and writes frames back.

| Threat | Defence |
|---|---|
| Cross-site WebSocket hijacking: a page on another site opens a connection with the user's cookies | `HandshakeNegotiator(allowedOrigins: [...])` refuses other origins with 403 (1830); origins compare without regard to case (ADR-005) |
| Memory exhaustion through a handshake that never ends | the head is limited to `maxRequestSize` (8192 bytes) and refused with 431 (1820) |
| Memory exhaustion through a huge frame or message | the declared length is checked against `maxPayloadSize` before the payload arrives, and fragments against `maxMessageSize`; both fail with 1009 (1805, 1808). The limits are per client: the application sizes them, the number of clients and PHP's `memory_limit` together |
| A client that stops reading while the server keeps sending | unsent output above `maxBufferedOutput` (16 MiB) disconnects that client; writes never block the loop (ADR-004) |
| A client that never answers the server's Close, or stops reading before the connection has closed | disconnected after `closeTimeout` (5 s) without an answer and without taking any output, whoever closed the connection; one that still takes output keeps its place, with at most `maxBufferedOutput` of unsent output and at most as much again that was already sent (ADR-004) |
| Stream desynchronisation through a 64-bit length with the top bit set, or a length in a longer encoding | refused with 1002 (1807, 1806) before anything else is read (ADR-001) |
| Unmasked client frames, reserved bits or opcodes, oversized or fragmented control frames | refused with 1002 (1800–1804) |
| Invalid UTF-8 in text messages or close reasons | refused with 1007 (1811, 1814); checked on the whole message |
| Smuggled handshake fields: a repeated Host, Origin, Key or Version, a field without a colon, control characters | refused with 400 (1824, 1831); the request line must be exactly `GET <target> HTTP/1.1` |
| Reflection of client data in responses or logs | refusals are fixed responses; exception messages are fixed text (E-047) |
| A handler exception taking the server down | caught per callback: `onError`, then a message or a Close by the exception's category; any fault without a family gets Close 1011, and so does an exception whose own `clientMessage()` throws (ADR-002, ADR-007) |
| A client the application refused in `onOpen` keeps sending messages | every exception from `onOpen` ends the connection, and nothing that client sends reaches `onMessage` (ADR-007) |

Out of scope, by design:

- Authentication and authorisation: the application reads cookies or a
  token from `HandshakeRequest` in `onOpen`, and refuses the client there by
  closing the connection or by throwing: any exception from `onOpen` closes
  it. An exception from `onMessage` that is answered with a message, such as
  a `PermissionDenied`, refuses that message only.
- Rate limits and limits on the number of connections: a reverse proxy or
  the application sets them.
- TLS: a reverse proxy terminates it, or the application's own loop with
  `Integration\TlsContext`.
- permessage-deflate and other extensions: not implemented, so reserved
  bits must be zero.

## Supply chain

- Runtime dependencies: kariricode/exception (exception families and the
  classification of a failure), kariricode/http (TLS settings and client
  certificates) and kariricode/router (routing by path), with the packages
  they require.
- `composer.lock` and `devkit.lock` are committed. `composer security` audits
  the runtime and the toolchain.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- Release tags are signed.

## ASVS 5.0 requirement map

The target is level 1; level 2 rows are listed where the package already
helps. ASVS verifies applications, so each row names what the package does
and what stays with the application; the threat model above gives the
reasoning. The package stores no credentials and keeps no sessions beyond
open connections. Requirement texts:
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0).

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V2.2.1 input validation | 1 | handshake fields: the request line must be exactly `GET <target> HTTP/1.1`, and a repeated Host, Origin, Key or Version, a field without a colon or control characters are refused with 400 (1824, 1831); frames: unmasked client frames, reserved bits and opcodes, oversized or fragmented control frames, non-minimal lengths and a 64-bit length with the top bit set are refused with 1002 (1800–1807); text and close reasons that are not UTF-8 get 1007 | — | `aMalformedRequestIsRefused`, `anInvalidHandshakeIsRefused`, `aBrokenRuleFailsWithItsCodeAndCloseCode`, `textThatIsNotUtf8IsInvalidPayload`, `aReasonThatIsNotUtf8IsInvalidPayload` |
| V4.4.1 WSS | 1 | `Integration\TlsContext` carries the TLS configuration when the application's loop terminates TLS | terminate TLS at a reverse proxy or with `TlsContext`; never serve `ws://` | `theTlsContextCarriesTheConfigurationWithoutCompression` |
| V4.4.2 Origin check | 2 | `HandshakeNegotiator(allowedOrigins: [...])` refuses other origins with 403 (1830), comparing without regard to case | list the application's origins | `theOriginAllowListIsEnforced` |
| V4.4.3, V4.4.4 WebSocket session tokens | 2 | `HandshakeRequest` exposes the cookies and headers of the handshake; every exception from `onOpen` ends the connection, before any message reaches `onMessage` (ADR-007) | authenticate in `onOpen` from the HTTPS session or a dedicated token, and close the connection or throw when that fails | `noMessageReachesAHandlerWhoseOnOpenFailed` |
| V15.2.2 resource-demanding functionality | 2 | the handshake head is capped at 8192 bytes (431, 1820); frame and message lengths are checked against `maxPayloadSize` and `maxMessageSize` before the payload arrives (1009); a client that stops reading is dropped above `maxBufferedOutput` (16 MiB); a closing client that neither answers nor takes output is dropped after `closeTimeout`; the frames of one read are parsed by offset, so a burst of small frames costs time linear in its size (ADR-009) | limit connections and rates at a reverse proxy; size the limits and `memory_limit` for the number of clients | `aReadOfManyFramesKeepsTheCutFrameForTheNextRead`, `aHeadAboveTheLimitIsRefusedWithOrWithoutItsEnd`, `theLimitIsEnforcedBeforeThePayloadArrives`, `theLimitCountsEveryFragment`, `aClientThatStopsReadingIsDroppedAtTheOutputLimit`, `aClientThatIgnoresTheServersCloseIsDroppedAfterTheCloseTimeout`, `aClientThatStopsReadingBeforeTheCloseIsDroppedAfterTheCloseTimeout`, `aClientThatTakesNoOutputIsDroppedAfterTheTimeout` |
| V16.5.1 generic error messages | 2 | refusals are fixed responses and exception messages are fixed text (E-047) | — | `aRejectionIsAFixedResponse` |
| V16.5.3 fail securely | 2 | a handler exception is caught per callback: `onError`, then a message or a Close by the exception's category, and Close 1011 for any fault without a family or whose own `clientMessage()` throws (ADR-007); an exception from `onOpen` always closes; exceptions from `onError` and `onClose` do not escape | — | `aProtocolErrorClosesWithItsCode`, `aFailureOfTheConnectionClosesItWithTheCodeOfItsCategory`, `noMessageReachesAHandlerWhoseOnOpenFailed`, `aFaultWhoseTextCannotBeReadEndsOnlyItsOwnConnection`, `exceptionsFromOnErrorAndOnCloseDoNotEscape` |
