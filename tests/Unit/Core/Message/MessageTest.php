<?php

declare(strict_types=1);

namespace KaririCode\WebSocket\Tests\Unit\Core\Message;

use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Result\ValidationError;
use KaririCode\Contract\Result\ValidationResult;
use KaririCode\Exception\Failure;
use KaririCode\WebSocket\Core\Message\Message;
use KaririCode\WebSocket\Enum\Opcode;
use KaririCode\WebSocket\Exception\InvalidMessageException;
use KaririCode\WebSocket\Exception\WsCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Message::class)]
final class MessageTest extends TestCase
{
    #[Test]
    public function textIsUtf8AndBinaryIsAnyBytes(): void
    {
        $text = Message::text('{"name":"São Paulo"}');
        $binary = Message::binary("\x00\x01\xFF");

        self::assertSame(Opcode::Text, $text->opcode);
        self::assertTrue($text->isText());
        self::assertFalse($text->isBinary());
        self::assertSame(21, $text->length());
        self::assertSame(Opcode::Binary, $binary->opcode);
        self::assertTrue($binary->isBinary());
        self::assertFalse($binary->isText());
        self::assertSame("\x00\x01\xFF", $binary->payload);
        self::assertSame('', Message::text('')->payload);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUtf8(): iterable
    {
        yield 'lone continuation byte' => ["\x80"];
        yield 'truncated sequence' => ["\xC3"];
        yield 'overlong encoding' => ["\xC0\xAF"];
        yield 'surrogate half' => ["\xED\xA0\x80"];
        yield 'above U+10FFFF' => ["\xF4\x90\x80\x80"];
        yield 'invalid byte' => ["ok\xFF"];
    }

    #[Test]
    #[DataProvider('invalidUtf8')]
    public function textThatIsNotUtf8IsRefused(string $payload): void
    {
        try {
            Message::text($payload);
            self::fail('invalid UTF-8 was accepted');
        } catch (InvalidMessageException $e) {
            self::assertSame(WsCode::TextNotUtf8, $e->errorCode);
        }

        self::assertSame($payload, Message::binary($payload)->payload);
    }

    #[Test]
    public function aFailureTravelsAsJsonWithItsCategoryAndOnlyTheFieldsItHas(): void
    {
        $notFound = new class ('[INV_7210] The invoice does not exist.') extends \RuntimeException implements NotFound {};
        $quota = new class ('quota') extends \RuntimeException implements ResourceExhausted {
            public ?int $retryAfterSeconds = 30;
        };

        $message = Message::failure(Failure::of($notFound));

        self::assertTrue($message->isText());
        self::assertSame('{"error":{"code":"NOT_FOUND","message":"The invoice does not exist.","reason":"INV_7210"}}', $message->payload);
        self::assertSame('{"error":{"code":"RESOURCE_EXHAUSTED","message":"Too many requests; try again later.","retryAfterSeconds":30}}', Message::failure(Failure::of($quota))->payload);
        self::assertSame('{"error":{"code":"INTERNAL","message":"The server could not complete the request."}}', Message::failure(Failure::of(new \LogicException('secret')))->payload);
    }

    #[Test]
    public function theFieldErrorsOfAValidationFailureAreListed(): void
    {
        $result = new class implements ValidationResult {
            public bool $isValid = false;

            /** @var list<ValidationError> */
            public array $errors;

            public function __construct()
            {
                $this->errors = [new class implements ValidationError {
                    public string $field = 'customer.email';
                    public string $code = 'email.format';
                    public string $message = 'The e-mail address is not valid.';
                }];
            }
        };

        self::assertSame(
            '{"error":{"code":"VALIDATION","message":"The request content is invalid.","errors":[{"field":"customer.email","code":"email.format","message":"The e-mail address is not valid."}]}}',
            Message::failure(Failure::invalid($result))->payload,
        );
    }

    #[Test]
    public function aTextThatIsNotUtf8IsRepairedRatherThanRefused(): void
    {
        $failure = Failure::of(new class ("Fatura S\xE3o Paulo n\xE3o existe.") extends \RuntimeException implements NotFound {});

        self::assertSame('{"error":{"code":"NOT_FOUND","message":"Fatura S' . "\u{FFFD}" . 'o Paulo n' . "\u{FFFD}" . 'o existe."}}', Message::failure($failure)->payload);
    }
}
