<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http;

use App\Infrastructure\Http\JsonRequest;
use App\Infrastructure\Http\MalformedRequest;
use App\Infrastructure\Http\ValidationFailed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;

final class JsonRequestTest extends TestCase
{
    public function testReturnsValidBody(): void
    {
        self::assertSame(['name' => 'Drama'], $this->decode('{"name": "Drama"}'));
    }

    #[DataProvider('malformedBodies')]
    public function testRejectsBodyThatIsNotJsonObject(string $body, string $message): void
    {
        $this->expectException(MalformedRequest::class);
        $this->expectExceptionMessage($message);

        $this->decode($body);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'empty body' => ['', 'Request body is not valid JSON'];
        yield 'broken JSON' => ['{"name": ', 'Request body is not valid JSON'];
        yield 'empty array' => ['[]', 'Request body must be a JSON object'];
        yield 'array' => ['["Drama"]', 'Request body must be a JSON object'];
        yield 'string' => ['"Drama"', 'Request body must be a JSON object'];
    }

    #[DataProvider('invalidBodies')]
    public function testRejectsBodyThatViolatesConstraints(string $body, string $message): void
    {
        try {
            $this->decode($body);
            self::fail('ValidationFailed expected');
        } catch (ValidationFailed $exception) {
            self::assertSame($message, $exception->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'missing field' => ['{}', 'name: This field is missing.'];
        yield 'extra field' => ['{"name": "Drama", "year": 1994}', 'year: This field was not expected.'];
        yield 'wrong type' => ['{"name": 5}', 'name: This value should be of type string.'];
        yield 'blank' => ['{"name": "   "}', 'name: This value should not be blank.'];
        yield 'too long' => ['{"name": "Comedy"}', 'name: This value is too long. It should have 5 characters or less.'];
        yield 'several violations' => [
            '{"name": "", "year": 1994}',
            'name: This value should not be blank. year: This field was not expected.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $body): array
    {
        $request = Request::create('/', 'POST', content: $body);

        return (new JsonRequest(Validation::createValidator()))->decode($request, $this->constraint());
    }

    /**
     * Ограничение как у жанра, но с короткой длиной, чтобы проверить сообщение о длине.
     */
    private function constraint(): Constraint
    {
        return new Assert\Collection(fields: [
            'name' => new Assert\Sequentially([
                new Assert\Type('string'),
                new Assert\NotBlank(normalizer: 'trim'),
                new Assert\Length(max: 5, normalizer: 'trim'),
            ]),
        ]);
    }
}
