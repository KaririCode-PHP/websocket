<?php

declare(strict_types=1);

/*
 * Instruction lane websocket-messages (KaririCode Specification 4.8.1
 * §13.4, ADR-009): the work the package adds to each message a server
 * receives and answers. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass gives one open
 * Session the bytes of 100 masked client text messages, built before the
 * passes: nine in ten in one frame, one in ten in two fragments, and a
 * Ping after every 25th. Each message is parsed, unmasked, assembled and
 * checked as UTF-8; a handler decodes its JSON and answers with a JSON text
 * message, which the session frames for the socket with the Pongs.
 */

use KaririCode\WebSocket\Contract\Connection;
use KaririCode\WebSocket\Contract\MessageHandler;
use KaririCode\WebSocket\Core\Connection\ConnectionPool;
use KaririCode\WebSocket\Core\Frame\FrameParser;
use KaririCode\WebSocket\Core\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Core\Message\Message;
use KaririCode\WebSocket\Core\Server\ServerContext;
use KaririCode\WebSocket\Core\Server\ServerOptions;
use KaririCode\WebSocket\Core\Server\Session;

require __DIR__ . '/../../vendor/autoload.php';

const LANE_MESSAGES = 100;
const LANE_MASK = "\x37\xfa\x21\x3d";

final class LaneMoves implements MessageHandler
{
    public int $answered = 0;

    public int $failed = 0;

    public function onOpen(Connection $connection): void {}

    public function onMessage(Connection $connection, Message $message): void
    {
        /** @var array{id: int, x: int, y: int} $move */
        $move = json_decode($message->payload, true, 4, JSON_THROW_ON_ERROR);
        $connection->send(Message::text(json_encode(['ack' => $move['id'], 'x' => $move['x'] + 1, 'y' => $move['y'] - 1], JSON_THROW_ON_ERROR)));
        ++$this->answered;
    }

    public function onClose(Connection $connection, int $code, string $reason): void {}

    public function onError(Connection $connection, Throwable $error): void
    {
        ++$this->failed;
    }
}

/** A masked client frame of at most 125 bytes (RFC 6455 §5.2). */
function lane_frame(int $opcode, string $payload, bool $fin = true): string
{
    return chr(($fin ? 0x80 : 0) | $opcode) . chr(0x80 | strlen($payload)) . LANE_MASK . FrameParser::applyMask($payload, LANE_MASK);
}

$wire = '';

for ($message = 0; $message < LANE_MESSAGES; ++$message) {
    $payload = json_encode(['op' => 'move', 'id' => $message, 'x' => $message * 3 % 640, 'y' => $message * 7 % 480], JSON_THROW_ON_ERROR);
    $half = intdiv(strlen($payload), 2);
    $wire .= $message % 10 === 9
        ? lane_frame(0x1, substr($payload, 0, $half), false) . lane_frame(0x0, substr($payload, $half))
        : lane_frame(0x1, $payload);
    $wire .= $message % 25 === 24 ? lane_frame(0x9, 'beat') : '';
}

$handler = new LaneMoves();
$negotiator = new HandshakeNegotiator(allowedOrigins: ['https://app.example.com']);
$session = new Session('203.0.113.9:51234', new ServerContext($handler, $negotiator, new ConnectionPool(), new ServerOptions()));
$session->receive("GET /game HTTP/1.1\r\nHost: game.example.com\r\nUpgrade: websocket\r\nConnection: Upgrade\r\n"
    . "Sec-WebSocket-Key: " . base64_encode('the sample nonce') . "\r\nSec-WebSocket-Version: 13\r\nOrigin: https://app.example.com\r\n\r\n");
$session->written(strlen($session->pending()));

$passes = max(1, (int) ($argv[1] ?? 1));
$bytes = 0;

for ($pass = 0; $pass < $passes; ++$pass) {
    $session->receive($wire);
    $bytes = strlen($session->pending());
    $session->written($bytes);
}

if ($handler->answered !== $passes * LANE_MESSAGES || $handler->failed !== 0 || $bytes < LANE_MESSAGES * 20) {
    fwrite(STDERR, "websocket-messages: a lane total is off\n");
    exit(1);
}
