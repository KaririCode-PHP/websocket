<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Tests\Unit\Core\Server;

use KaririCode\Contract\Exception\ClientSafe;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\ContainerFailure;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\PermissionDenied;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Unauthenticated;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Exception\Category;
use KaririCode\WebSocket\Contract\Connection;
use KaririCode\WebSocket\Contract\MessageHandler;
use KaririCode\WebSocket\Core\Connection\ConnectionPool;
use KaririCode\WebSocket\Core\Connection\WebSocketConnection;
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Core\Message\Message;
use KaririCode\WebSocket\Core\Server\ServerContext;
use KaririCode\WebSocket\Core\Server\ServerOptions;
use KaririCode\WebSocket\Core\Server\Session;
use KaririCode\WebSocket\Enum\CloseCode;
use KaririCode\WebSocket\Enum\ConnectionState;
use KaririCode\WebSocket\Exception\FrameException;
use KaririCode\WebSocket\Exception\TextNotUtf8Exception;
use KaririCode\WebSocket\Exception\WsCode;
use KaririCode\WebSocket\Tests\Support\Client;
use KaririCode\WebSocket\Tests\Support\RecordingHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Session::class)]
#[CoversClass(ServerContext::class)]
final class SessionTest extends TestCase
{
    private const string ACCEPTED = "HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: " . Client::ACCEPT . "\r\n\r\n";

    /** Close 1008, the end of an opening the application refused. */
    private const string REFUSED = "\x88\x12\x03\xF0Policy Violation";

    private ConnectionPool $pool;

    protected function setUp(): void
    {
        $this->pool = new ConnectionPool();
    }

    // ── Opening handshake ────────────────────────────────────────────────

    #[Test]
    public function anAcceptedHandshakeOpensAPooledConnection(): void
    {
        $handler = new RecordingHandler();
        $session = $this->session($handler);

        $session->receive(Client::handshake());

        self::assertSame(self::ACCEPTED, $session->pending());
        $connection = $session->connection();
        self::assertInstanceOf(WebSocketConnection::class, $connection);
        self::assertSame('203.0.113.9:51234', $connection->remoteAddress());
        self::assertSame('/chat', $connection->path());
        self::assertSame(16, strlen($connection->id()));
        self::assertSame($connection, $this->pool->get($connection->id()));
        self::assertSame(['open'], $handler->events);
        self::assertFalse($session->isDone());
    }

    #[Test]
    public function theHandshakeMayArriveInPieces(): void
    {
        $session = $this->session(new RecordingHandler());
        $head = Client::handshake();

        $session->receive(substr($head, 0, 20));
        self::assertSame('', $session->pending());
        self::assertNull($session->connection());

        $session->receive(substr($head, 20));
        self::assertSame(self::ACCEPTED, $session->pending());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRefusedHandshakeGetsAFixedResponseAndNoConnection(): void
    {
        $handler = new RecordingHandler();
        $session = $this->session($handler, new HandshakeNegotiator(allowedOrigins: ['https://other.example']));

        $session->receive(Client::handshake());
        self::assertSame(HandshakeNegotiator::rejection(403), $session->pending());
        $session->written(10);
        $session->receive(Client::text('ignored'));

        self::assertSame(substr(HandshakeNegotiator::rejection(403), 10), $session->pending(), 'later bytes change nothing');
        self::assertNull($session->connection());
        self::assertFalse($session->isDone(), 'the rejection still has to be written');
        $session->written(strlen($session->pending()));
        self::assertTrue($session->isDone());
        $session->end();
        self::assertSame([], $handler->events, 'no connection, no events');
        self::assertCount(0, $this->pool);
    }

    #[Test]
    public function framesSentRightAfterTheHandshakeAreKept(): void
    {
        $handler = new RecordingHandler();
        $session = $this->session($handler);

        $session->receive(Client::handshake() . Client::text('first'));

        self::assertSame(['open', 'message'], $handler->events);
        self::assertSame('first', $handler->messages[0]->payload);
    }

    // ── Messages and control frames ──────────────────────────────────────

    #[Test]
    public function fragmentsWithAPingBetweenThemBecomeOneMessage(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);

        $session->receive(Client::text('Hel', fin: false) . Client::frame(0x9, 'are you there') . Client::frame(0x0, 'lo'));

        self::assertSame('Hello', $handler->messages[0]->payload ?? null);
        self::assertSame("\x8A\x0Dare you there", $session->pending(), 'the ping got its pong');
    }

    #[Test]
    public function aReadOfManyFramesKeepsTheCutFrameForTheNextRead(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);
        $burst = str_repeat(Client::frame(0xA) . Client::text('m'), 500);
        $cut = Client::text('the last one');

        $session->receive($burst . substr($cut, 0, 9));
        $session->receive(substr($cut, 9));

        self::assertCount(501, $handler->messages);
        self::assertSame('the last one', $handler->messages[500]->payload);
        self::assertSame('', $session->pending(), 'pongs are ignored and no frame failed');
    }

    #[Test]
    public function aFrameMayArriveInPiecesAndPongsAreIgnored(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);
        $bytes = Client::frame(0xA, 'unsolicited') . Client::frame(0x2, "\x00\x01");

        foreach (str_split($bytes, 3) as $piece) {
            $session->receive($piece);
        }

        self::assertCount(1, $handler->messages);
        self::assertTrue($handler->messages[0]->isBinary());
        self::assertSame('', $session->pending());
    }

    #[Test]
    public function theHandlerCanAnswerThroughTheConnection(): void
    {
        $session = $this->opened(new RecordingHandler(onMessage: static function (Connection $connection, Message $message): void {
            $connection->send(Message::text(strtoupper($message->payload)));
        }));

        $session->receive(Client::text('echo'));

        self::assertSame("\x81\x04ECHO", $session->pending());
    }

    // ── Closing handshake ────────────────────────────────────────────────

    #[Test]
    public function theClientsCloseIsEchoedAndTheServerClosesFirst(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);

        $session->receive(Client::close(1001, 'tab closed') . Client::text('after close'));

        self::assertSame("\x88\x02\x03\xE9", $session->pending());
        self::assertSame([[1001, 'tab closed']], $handler->closes);
        self::assertSame([], $handler->messages, 'nothing after the Close is read');
        $session->written(4);
        self::assertTrue($session->isDone());
        $session->end();
        self::assertSame(ConnectionState::Closed, $session->connection()?->state());
        self::assertSame([[1001, 'tab closed']], $handler->closes, 'onClose runs once');
    }

    #[Test]
    public function aCloseWithoutCodeIsEchoedEmptyAndReportedAs1005(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);

        $session->receive(Client::close(null));

        self::assertSame("\x88\x00", $session->pending());
        self::assertSame([[1005, '']], $handler->closes);
    }

    #[Test]
    public function theServersCloseWaitsForTheClientsAnswer(): void
    {
        $handler = new RecordingHandler(onMessage: static function (Connection $connection): void {
            $connection->close(CloseCode::PolicyViolation, 'rate limit');
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('spam'));
        self::assertSame("\x88\x0C\x03\xF0rate limit", $session->pending());
        $session->written(14);

        $session->receive(Client::text('more spam') . Client::frame(0x9, 'ping'));
        self::assertSame('', $session->pending(), 'no data and no pong after the server sent Close');
        self::assertCount(1, $handler->messages);

        $session->tick(100.0, 5.0);
        $session->tick(104.9, 5.0);
        self::assertFalse($session->isDone());

        $session->receive(Client::close(1008));
        self::assertSame('', $session->pending(), 'the server already sent its Close');
        self::assertTrue($session->isDone());
        self::assertSame([[1008, '']], $handler->closes);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aClientThatNeverAnswersIsDroppedAfterTheTimeout(): void
    {
        $handler = new RecordingHandler(onOpen: static function (Connection $connection): void {
            $connection->close();
        });
        $session = $this->opened($handler);
        $session->written(strlen($session->pending()));

        $session->tick(10.0, 5.0);
        $session->tick(14.0, 5.0);
        self::assertFalse($session->isDone());
        $session->tick(15.0, 5.0);
        self::assertTrue($session->isDone());

        $session->end();
        self::assertSame([[1006, '']], $handler->closes);
    }

    /**
     * @return iterable<string, array{RecordingHandler, string, list<array{int, string}>}> the handler, what the client sends, and what onClose hears
     */
    public static function endsWithUnsentOutput(): iterable
    {
        $close = static function (Connection $connection): void {
            $connection->close(CloseCode::NormalClosure);
        };
        $refuse = static function (): void {
            throw new class ('members only') extends \RuntimeException implements PermissionDenied {};
        };

        yield 'close() by the application' => [new RecordingHandler(onMessage: $close), Client::handshake() . Client::text('bye'), [[1006, '']]];
        yield 'a failed onOpen' => [new RecordingHandler(onOpen: $refuse), Client::handshake(), [[1006, '']]];
        yield 'the client\'s own Close' => [new RecordingHandler(), Client::handshake() . Client::close(1000), [[1000, '']]];
        yield 'a protocol error' => [new RecordingHandler(), Client::handshake() . Client::frame(0x3), [[1002, 'Protocol Error']]];
        yield 'a refused handshake' => [new RecordingHandler(), "BREW /pot HTTP/1.1\r\n\r\n", []];
    }

    /**
     * @param list<array{int, string}> $closes
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('endsWithUnsentOutput')]
    public function aClientThatTakesNoOutputIsDroppedAfterTheTimeout(RecordingHandler $handler, string $bytes, array $closes): void
    {
        $session = $this->session($handler);
        $session->receive($bytes);

        $session->tick(10.0, 5.0);
        $session->written(0);
        $session->tick(14.9, 5.0);
        self::assertFalse($session->isDone(), 'the output may still be written');
        self::assertNotSame('', $session->pending());

        $session->tick(15.0, 5.0);
        self::assertTrue($session->isDone());
        self::assertSame('', $session->pending(), 'the unsent output is given up');
        $session->end();
        self::assertSame($closes, $handler->closes);
    }

    #[Test]
    public function aSlowClientThatStillTakesOutputIsNotDropped(): void
    {
        $handler = new RecordingHandler(onMessage: static function (Connection $connection): void {
            $connection->send(Message::binary(str_repeat('x', 100)));
            $connection->close(CloseCode::NormalClosure);
        });
        $session = $this->opened($handler);
        $session->receive(Client::text('report'));

        foreach ([10.0, 14.0, 18.0, 22.0] as $now) {
            $session->tick($now, 5.0);
            self::assertFalse($session->isDone());
            self::assertNotSame('', $session->pending());
            $session->written(20);
        }

        self::assertSame(102 + 4 - 80, strlen($session->pending()), 'the rest of the frame and the Close');
        $session->written(26);
        $session->tick(26.0, 5.0);
        self::assertFalse($session->isDone(), 'the wait for the client\'s Close starts when the server\'s own is written');
        $session->tick(31.0, 5.0);
        self::assertTrue($session->isDone());
    }

    #[Test]
    public function aTimeoutOfZeroStillGivesTheOutputOneRound(): void
    {
        $session = $this->opened(new RecordingHandler(onMessage: static function (Connection $connection): void {
            $connection->close(CloseCode::NormalClosure);
        }));
        $session->receive(Client::text('bye'));

        $session->tick(10.0, 0.0);
        self::assertSame("\x88\x02\x03\xE8", $session->pending());
        self::assertFalse($session->isDone());

        $session->tick(10.0, 0.0);
        self::assertTrue($session->isDone(), 'the socket took nothing');
    }

    #[Test]
    public function aTickOnAnOpenOrFinishedSessionChangesNothing(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);

        $session->tick(0.0, 0.0);
        self::assertFalse($session->isDone());

        $session->receive(Client::close());
        $session->tick(1.0, 0.0);
        self::assertSame("\x88\x02\x03\xE8", $session->pending());
    }

    #[Test]
    public function beforeTheHandshakeTickAndShutdownOnlyEndTheSession(): void
    {
        $handler = new RecordingHandler();
        $session = $this->session($handler);
        $session->receive("GET / HTTP/1.1\r\n");

        $session->tick(1.0, 0.0);
        self::assertFalse($session->isDone());

        $session->shutdown(CloseCode::GoingAway);
        self::assertTrue($session->isDone());
        self::assertSame('', $session->pending());
        self::assertSame([], $handler->events);
        self::assertCount(0, $this->pool);
    }

    #[Test]
    public function aDroppedTcpConnectionIsReportedAs1006(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);
        $session->receive(Client::text('Hel', fin: false));

        $session->end();
        $session->receive(Client::frame(0x0, 'lo'));

        self::assertSame([[1006, '']], $handler->closes);
        self::assertSame([], $handler->messages);
        self::assertSame('', $session->pending());
        self::assertTrue($session->isDone());
    }

    #[Test]
    public function shutdownSendsGoingAway(): void
    {
        $handler = new RecordingHandler();
        $session = $this->opened($handler);

        $session->shutdown(CloseCode::GoingAway);

        self::assertSame("\x88\x0C\x03\xE9Going Away", $session->pending());
        self::assertSame([[1001, 'Going Away']], $handler->closes);
        $session->written(14);
        self::assertTrue($session->isDone());
    }

    // ── Failures ─────────────────────────────────────────────────────────

    #[Test]
    #[Group('fail-closed')]
    public function aProtocolErrorClosesWithItsCode(): void
    {
        $cases = [
            [Client::frame(0x1, 'x', masked: false), WsCode::UnmaskedClientFrame, "\x88\x10\x03\xEAProtocol Error", 1002],
            [Client::text("\xFF"), WsCode::InvalidUtf8, "\x88\x16\x03\xEFInvalid Payload Data", 1007],
            [Client::frame(0x2, str_repeat('x', 101)), WsCode::FrameTooLarge, "\x88\x11\x03\xF1Message Too Big", 1009],
            [Client::frame(0x0, 'orphan'), WsCode::UnexpectedContinuation, "\x88\x10\x03\xEAProtocol Error", 1002],
            [Client::frame(0x8, "\x03"), WsCode::InvalidClosePayload, "\x88\x10\x03\xEAProtocol Error", 1002],
        ];

        foreach ($cases as [$bytes, $code, $close, $reported]) {
            $handler = new RecordingHandler();
            $session = $this->opened($handler, new ServerOptions(maxPayloadSize: 100));

            $session->receive($bytes . Client::text('never read'));

            self::assertSame($close, $session->pending());
            self::assertSame(['open', 'error', 'close'], $handler->events);
            self::assertInstanceOf(FrameException::class, $handler->errors[0]);
            self::assertSame($code, $handler->errors[0]->errorCode);
            self::assertSame($reported, $handler->closes[0][0]);
            $session->written(strlen($close));
            self::assertTrue($session->isDone());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function anExceptionFromTheHandlerClosesWith1011(): void
    {
        $failure = new \RuntimeException('database down');
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('query'));

        self::assertSame([$failure], $handler->errors);
        self::assertSame("\x88\x10\x03\xF3Internal Error", $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
        self::assertSame([], $handler->closes, 'the closing handshake runs as usual');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aContainerFailureFromTheHandlerClosesWith1011(): void
    {
        $failure = new class ('the service could not be built') extends \RuntimeException implements ContainerFailure {};
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('query'));

        self::assertSame("\x88\x10\x03\xF3Internal Error", $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
    }

    #[Test]
    #[Group('fail-closed')]
    public function anExceptionFromOnOpenClosesWith1011(): void
    {
        $handler = new RecordingHandler(onOpen: static function (): void {
            throw new \LogicException('no seat left');
        });
        $session = $this->session($handler);

        $session->receive(Client::handshake());

        self::assertSame(self::ACCEPTED . "\x88\x10\x03\xF3Internal Error", $session->pending());
        self::assertCount(1, $handler->errors);
    }

    /** PHP lets an implementation rename the parameters of an interface. */
    #[Test]
    public function aHandlerMayNameItsParametersAsItLikes(): void
    {
        $handler = new class implements MessageHandler {
            /** @var list<array{int, string}> */
            public array $ends = [];

            /** @var list<\Throwable> */
            public array $failures = [];

            public function onOpen(Connection $client): void {}

            public function onMessage(Connection $client, Message $incoming): void {}

            public function onClose(Connection $client, int $status, string $why): void
            {
                $this->ends[] = [$status, $why];
            }

            public function onError(Connection $client, \Throwable $failure): void
            {
                $this->failures[] = $failure;
            }
        };
        $session = $this->opened($handler);

        $session->receive(Client::close(1001, 'tab closed'));

        self::assertSame([], $handler->failures);
        self::assertSame([[1001, 'tab closed']], $handler->ends);
    }

    /** ADR-007: an error the client can act on travels as a message; the connection stays open. */
    #[Test]
    public function aFaultTheClientCanActOnTravelsAsAMessage(): void
    {
        $failure = new class ('[INV_7210] The invoice does not exist.') extends \RuntimeException implements NotFound {};
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('invoice 42'));

        $json = '{"error":{"code":"NOT_FOUND","message":"The invoice does not exist.","reason":"INV_7210"}}';
        self::assertSame("\x81" . chr(strlen($json)) . $json, $session->pending());
        self::assertSame(ConnectionState::Open, $session->connection()?->state());
        self::assertSame([$failure], $handler->errors);
        self::assertFalse($session->isDone());
    }

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function faultsTheClientCanActOn(): iterable
    {
        yield 'Validation' => [new class ('invalid') extends \RuntimeException implements Validation {}];
        yield 'Protocol' => [new class ('out of order') extends \RuntimeException implements Protocol {}];
        yield 'PermissionDenied' => [new class ('not yours') extends \RuntimeException implements PermissionDenied {}];
        yield 'Conflict' => [new class ('already paid') extends \RuntimeException implements Conflict {}];
        yield 'DeadlineExceeded' => [new class ('too late') extends \RuntimeException implements DeadlineExceeded {}];
        yield 'ResourceExhausted' => [new class ('quota used up') extends \RuntimeException implements ResourceExhausted {
            public ?int $retryAfterSeconds { get => null; }
        }];
    }

    #[Test]
    #[DataProvider('faultsTheClientCanActOn')]
    public function everyFaultTheClientCanActOnKeepsTheConnectionOpen(\Throwable $failure): void
    {
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('pay invoice 42'));

        self::assertStringStartsWith("\x81", $session->pending(), 'a text message, no Close');
        self::assertStringContainsString('"code":"' . Category::of($failure)->value . '"', $session->pending());
        self::assertSame(ConnectionState::Open, $session->connection()?->state());
    }

    #[Test]
    public function aRateLimitedMessageCarriesItsDelayAndKeepsTheConnection(): void
    {
        $handler = new RecordingHandler(onMessage: static function (): void {
            throw new class ('quota used up') extends \RuntimeException implements ResourceExhausted {
                public ?int $retryAfterSeconds = 30;
            };
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('again'));

        $json = '{"error":{"code":"RESOURCE_EXHAUSTED","message":"Too many requests; try again later.","retryAfterSeconds":30}}';
        self::assertSame("\x81" . chr(strlen($json)) . $json, $session->pending());
        self::assertSame(ConnectionState::Open, $session->connection()?->state());
    }

    /**
     * @return iterable<string, array{\Throwable, non-empty-string}>
     */
    public static function failuresOfTheConnection(): iterable
    {
        yield 'Unauthenticated: 1008' => [new class ('token expired') extends \RuntimeException implements Unauthenticated {}, "\x88\x12\x03\xF0Policy Violation"];
        yield 'Runtime: 1013' => [new class ('broker down') extends \RuntimeException implements Runtime {}, "\x88\x11\x03\xF5Try Again Later"];
        yield 'no family: 1011' => [new \TypeError('null given'), "\x88\x10\x03\xF3Internal Error"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('failuresOfTheConnection')]
    public function aFailureOfTheConnectionClosesItWithTheCodeOfItsCategory(\Throwable $failure, string $close): void
    {
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('query'));

        self::assertSame($close, $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
        self::assertSame([$failure], $handler->errors);
    }

    /** A Message this package refuses is the handler's mistake: 1011, although its family is Validation. */
    #[Test]
    public function aMistakeOfTheHandlerWithThisPackageClosesWith1011(): void
    {
        $handler = new RecordingHandler(onMessage: static function (Connection $connection): void {
            $connection->send(Message::text("\xFF"));
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('query'));

        self::assertSame("\x88\x10\x03\xF3Internal Error", $session->pending());
    }

    /** Sending on a connection that is no longer open is the handler's mistake too: 1011, not the 1013 of Runtime. */
    #[Test]
    public function sendingOnAClosedConnectionClosesWith1011(): void
    {
        $other = $this->opened(new RecordingHandler());
        $gone = $other->connection();
        $other->end();
        self::assertNotNull($gone);

        $handler = new RecordingHandler(onMessage: static function () use ($gone): void {
            $gone->send(Message::text('hello'));
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('relay'));

        self::assertSame("\x88\x10\x03\xF3Internal Error", $session->pending());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFaultWhoseTextCannotBeReadClosesWith1011(): void
    {
        $failure = self::unreadable();
        $handler = new RecordingHandler(onMessage: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->opened($handler);

        $session->receive(Client::text('first') . Client::text('second'));

        self::assertSame("\x88\x10\x03\xF3Internal Error", $session->pending());
        self::assertSame(['open', 'message', 'error', 'error'], $handler->events, 'the second message is discarded');
        self::assertSame($failure, $handler->errors[0]);
        self::assertSame('no translation', $handler->errors[1]->getMessage());
    }

    #[Test]
    public function onErrorMayCloseTheConnectionAndThenNoMessageFollows(): void
    {
        $handler = new RecordingHandler(
            onMessage: static function (): void {
                throw new class ('gone') extends \RuntimeException implements NotFound {};
            },
            onError: static function (Connection $connection): void {
                $connection->close(4404, 'gone');
            },
        );
        $session = $this->opened($handler);

        $session->receive(Client::text('query'));

        self::assertSame("\x88\x06\x11\x34gone", $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
    }

    // ── A failed opening (ADR-007): every exception from onOpen ends the connection ──

    #[Test]
    #[Group('fail-closed')]
    public function aFaultTheClientCanActOnInOnOpenIsAnsweredAndThenClosed(): void
    {
        $handler = new RecordingHandler(onOpen: static function (): void {
            throw new class ('The room does not exist.') extends \RuntimeException implements NotFound {};
        });
        $session = $this->session($handler);

        $session->receive(Client::handshake());

        $json = '{"error":{"code":"NOT_FOUND","message":"The room does not exist."}}';
        self::assertSame(self::ACCEPTED . "\x81" . chr(strlen($json)) . $json . self::REFUSED, $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
    }

    /**
     * @return iterable<string, array{\Throwable, non-empty-string, bool}> the failure, the Close, and whether a message comes before it
     */
    public static function failuresOfTheOpening(): iterable
    {
        foreach (self::faultsTheClientCanActOn() as $name => [$failure]) {
            yield $name . ': 1008 after the message' => [$failure, self::REFUSED, true];
        }

        foreach (self::failuresOfTheConnection() as $name => [$failure, $close]) {
            yield $name => [$failure, $close, false];
        }

        yield 'Configuration: 1011' => [TextNotUtf8Exception::forMessage(), "\x88\x10\x03\xF3Internal Error", false];
        yield 'ContainerFailure: 1011' => [new class ('not built') extends \RuntimeException implements ContainerFailure {}, "\x88\x10\x03\xF3Internal Error", false];
    }

    /**
     * @param non-empty-string $close
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('failuresOfTheOpening')]
    public function noMessageReachesAHandlerWhoseOnOpenFailed(\Throwable $failure, string $close, bool $answered): void
    {
        $handler = new RecordingHandler(onOpen: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->session($handler);

        $session->receive(Client::handshake() . Client::text('sent with the handshake'));

        $output = $session->pending();
        self::assertStringStartsWith(self::ACCEPTED, $output);
        self::assertStringEndsWith($close, $output);
        self::assertSame($answered, str_contains($output, '{"error":{"code":"' . Category::of($failure)->value . '"'));
        self::assertSame([$failure], $handler->errors);

        $session->written(strlen($output));
        $session->receive(Client::text('sent before the Close arrived') . Client::frame(0x9, 'ping'));
        self::assertSame('', $session->pending(), 'neither an answer nor a pong after the Close');
        self::assertSame(['open', 'error'], $handler->events);

        $session->receive(Client::close(1008));
        self::assertTrue($session->isDone());
        $session->end();
        self::assertSame(['open', 'error', 'close'], $handler->events);
        self::assertSame([[1008, '']], $handler->closes, 'onClose runs once');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRefusedClientThatIgnoresTheCloseIsDroppedAfterTheTimeout(): void
    {
        $handler = $this->refusing();
        $session = $this->opened($handler);
        $session->written(strlen($session->pending()));

        $session->tick(10.0, 5.0);
        $session->receive(Client::text('still here'));
        $session->tick(15.0, 5.0);

        self::assertTrue($session->isDone());
        $session->end();
        self::assertSame(['open', 'error', 'close'], $handler->events);
        self::assertSame([[1006, '']], $handler->closes);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailedOpeningClosesAlthoughOnErrorThrowsToo(): void
    {
        $handler = $this->refusing(failOnError: true);
        $session = $this->session($handler);

        $session->receive(Client::handshake() . Client::text('sent with the handshake'));

        self::assertStringEndsWith(self::REFUSED, $session->pending());
        self::assertSame(ConnectionState::Closing, $session->connection()?->state());
        self::assertSame(['open', 'error'], $handler->events);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailedOpeningWhoseTextCannotBeReadClosesWith1011(): void
    {
        $failure = self::unreadable();
        $handler = new RecordingHandler(onOpen: static function () use ($failure): void {
            throw $failure;
        });
        $session = $this->session($handler);

        $session->receive(Client::handshake() . Client::text('sent with the handshake'));
        $session->receive(Client::text('sent before the Close arrived'));

        self::assertSame(self::ACCEPTED . "\x88\x10\x03\xF3Internal Error", $session->pending());
        self::assertSame(['open', 'error', 'error'], $handler->events);
        self::assertSame($failure, $handler->errors[0]);
        self::assertSame('no translation', $handler->errors[1]->getMessage());
    }

    #[Test]
    #[Group('fail-closed')]
    public function onErrorMayChooseTheCloseOfAFailedOpening(): void
    {
        $session = $this->session($this->refusing(onError: static function (Connection $connection): void {
            $connection->close(4403, 'members only');
        }));

        $session->receive(Client::handshake());

        self::assertSame(self::ACCEPTED . "\x88\x0E\x11\x33members only", $session->pending(), 'one Close and no message');
    }

    #[Test]
    #[Group('fail-closed')]
    public function exceptionsFromOnErrorAndOnCloseDoNotEscape(): void
    {
        $handler = new RecordingHandler(failOnError: true, failOnClose: true);
        $session = $this->opened($handler);

        $session->receive(Client::frame(0x3));

        self::assertSame(['open', 'error', 'close', 'error'], $handler->events);
        self::assertInstanceOf(\LogicException::class, $handler->errors[1]);
    }

    #[Test]
    public function writtenRemovesOnlyWhatTheSocketTook(): void
    {
        $session = $this->session(new RecordingHandler());
        $session->receive(Client::handshake());

        $session->written(9);

        self::assertSame(substr(self::ACCEPTED, 9), $session->pending());
    }

    /** An exception whose own text for the client fails. */
    private static function unreadable(): \Throwable
    {
        return new class ('members only') extends \RuntimeException implements ClientSafe, PermissionDenied {
            #[\Override]
            public function clientMessage(): string
            {
                throw new \LogicException('no translation');
            }
        };
    }

    #[Test]
    public function theOutputCanBeTakenInChunks(): void
    {
        $session = $this->opened(new RecordingHandler(onMessage: static function (Connection $connection, Message $message): void {
            $connection->send(Message::text($message->payload));
        }));
        $session->receive(Client::text('0123456789'));

        self::assertSame(12, $session->unsent());
        self::assertSame("\x81\x0A01", $session->chunk(4));
        self::assertSame("\x81\x0A01", $session->chunk(4), 'a chunk stays until written() says it left');

        $session->written(4);
        self::assertSame(8, $session->unsent());
        self::assertSame('234', $session->chunk(3));
        self::assertSame('23456789', $session->pending());

        $session->receive(Client::text('ab'));
        self::assertSame(12, $session->unsent(), 'new output follows the rest of the old');
        $session->written(9);
        self::assertSame(3, $session->unsent());
        self::assertSame("\x02ab", $session->chunk(100));
        $session->written(3);
        self::assertSame(0, $session->unsent());
        self::assertSame('', $session->chunk(100));
    }

    #[Test]
    public function outputWrittenInSmallStepsArrivesWhole(): void
    {
        $session = $this->opened(new RecordingHandler(onMessage: static function (Connection $connection, Message $message): void {
            $connection->send(Message::binary($message->payload));
        }));
        $payload = random_bytes(5000);
        $received = '';

        foreach (str_split($payload, 1000) as $part) {
            $session->receive(Client::frame(0x2, $part));
            $chunk = $session->chunk(300);   // slower than the output grows
            $received .= $chunk;
            $session->written(strlen($chunk));
        }

        while ($session->unsent() > 0) {
            $chunk = $session->chunk(300);
            $received .= $chunk;
            $session->written(strlen($chunk));
        }

        $frames = '';

        foreach (str_split($payload, 1000) as $part) {
            $frames .= "\x82\x7E\x03\xE8" . $part;
        }

        self::assertSame($frames, $received);
    }

    #[Test]
    public function outputThatNeverRunsOutDoesNotKeepWhatWasSent(): void
    {
        $session = $this->opened(new RecordingHandler(onMessage: static function (Connection $connection): void {
            $connection->send(Message::binary(str_repeat('x', 100_000)));
        }));
        $session->receive(Client::text('start'));
        $before = memory_get_usage();

        for ($round = 0; $round < 100; ++$round) {
            $session->receive(Client::text('more'));
            $session->written(strlen($session->chunk(100_010)));   // one frame leaves, one stays
        }

        self::assertSame(100_010, $session->unsent());
        self::assertLessThan(2_000_000, memory_get_usage() - $before, '10 MB went through');
    }

    #[Test]
    public function theEndGivesUpTheUnsentOutput(): void
    {
        $session = $this->opened(new RecordingHandler());
        $connection = $session->connection();
        self::assertNotNull($connection);
        $connection->send(Message::text('in the output'));
        self::assertSame(15, $session->unsent());
        $connection->send(Message::text('in the outbox'));

        $session->end();

        self::assertSame('', $session->pending());
        self::assertTrue($session->isDone());
    }

    /**
     * A handler that authorizes in onOpen and throws PermissionDenied.
     *
     * @param (\Closure(Connection, \Throwable): void)|null $onError
     */
    private function refusing(bool $failOnError = false, ?\Closure $onError = null): RecordingHandler
    {
        return new RecordingHandler(
            onOpen: static function (): void {
                throw new class ('members only') extends \RuntimeException implements PermissionDenied {};
            },
            failOnError: $failOnError,
            onError: $onError,
        );
    }

    private function session(MessageHandler $handler, HandshakeNegotiator $negotiator = new HandshakeNegotiator(), ServerOptions $options = new ServerOptions()): Session
    {
        return new Session('203.0.113.9:51234', new ServerContext($handler, $negotiator, $this->pool, $options));
    }

    private function opened(MessageHandler $handler, ServerOptions $options = new ServerOptions()): Session
    {
        $session = $this->session($handler, options: $options);
        $session->receive(Client::handshake());
        $output = $session->pending();
        $session->written(strlen(self::ACCEPTED));
        self::assertStringStartsWith(self::ACCEPTED, $output);

        return $session;
    }
}
