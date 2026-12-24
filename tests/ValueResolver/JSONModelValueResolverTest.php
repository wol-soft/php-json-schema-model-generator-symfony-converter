<?php

declare(strict_types=1);

namespace PHPModelGenerator\Bundle\Tests\ValueResolver;

use App\Model\Person;
use App\SingleErrorModel\Person as SingleErrorPerson;
use Exception;
use JsonException;
use PHPModelGenerator\Accessor\Meta;
use PHPModelGenerator\Bundle\ValueResolver\JSONModelValueResolver;
use PHPModelGenerator\Exception\ErrorRegistryException;
use PHPModelGenerator\Exception\ErrorRegistryExceptionInterface;
use PHPModelGenerator\Exception\Generic\InvalidTypeException;
use PHPModelGenerator\Exception\ValidationException;
use PHPModelGenerator\Interfaces\JSONModelInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Throwable;

class JSONModelValueResolverTest extends TestCase
{
    public function testModelIsCreatedFromTheBody(): void
    {
        $resolved = $this->resolve(Person::class, '{"name": "Walter", "age": 42}');

        $this->assertCount(1, $resolved);
        $this->assertInstanceOf(Person::class, $resolved[0]);
        $this->assertSame('Walter', $resolved[0]->getName());
        $this->assertSame(42, $resolved[0]->getAge());
    }

    public function testNullableArgumentWithDefaultValueIsCreatedFromTheBody(): void
    {
        $argument = new ArgumentMetadata('person', Person::class, false, true, null, true);

        [$person] = (new JSONModelValueResolver())->resolve(
            Request::create('/', 'POST', content: '{"name": "Walter"}'),
            $argument,
        );

        $this->assertSame('Walter', $person->getName());

        // An empty body is an empty object, the argument must not fall back to its default value
        $this->expectException(BadRequestHttpException::class);

        (new JSONModelValueResolver())->resolve(Request::create('/', 'POST'), $argument);
    }

    #[DataProvider('unsupportedArgumentDataProvider')]
    public function testUnsupportedArgumentIsLeftToOtherResolvers(?string $type, bool $isVariadic = false): void
    {
        // A malformed body must not be rejected for a controller which does not use a model
        $this->assertSame([], $this->resolve($type, '{broken', $isVariadic));
    }

    public static function unsupportedArgumentDataProvider(): array
    {
        return [
            'No type' => [null],
            'Scalar type' => ['string'],
            'Unknown class' => ['App\Model\Unknown'],
            'Class which is no model' => [stdClass::class],
            'Interface of the models' => [JSONModelInterface::class],
            'Union type' => [Person::class . '|' . SingleErrorPerson::class],
            'Variadic argument' => [Person::class, true],
        ];
    }

    #[DataProvider('malformedBodyDataProvider')]
    public function testMalformedBodyIsRejected(string $body): void
    {
        $exception = $this->getResolveException(Person::class, $body);

        $this->assertSame(400, $exception->getStatusCode());
        $this->assertInstanceOf(JsonException::class, $exception->getPrevious());
        // The reason is provided by PHP, since PHP 8.6 it contains the location of the error
        $this->assertMatchesRegularExpression(
            '/^Invalid request body: malformed JSON \(Syntax error( near location \d+:\d+)?\)$/',
            $exception->getMessage(),
        );
    }

    public static function malformedBodyDataProvider(): array
    {
        return [
            'Unclosed object' => ['{broken'],
            'Only whitespace' => [' '],
            'Form data' => ['name=Walter&age=42'],
        ];
    }

    #[DataProvider('noObjectBodyDataProvider')]
    public function testBodyWhichIsNoJsonObjectIsRejected(string $body, string $expectedMessage): void
    {
        $exception = $this->getResolveException(Person::class, $body);

        $this->assertSame(400, $exception->getStatusCode());
        $this->assertSame($expectedMessage, $exception->getMessage());
        $this->assertNull($exception->getPrevious());
    }

    public static function noObjectBodyDataProvider(): array
    {
        return [
            'String' => ['"text"', "Invalid request body: requires a JSON object, got 'string'"],
            'Integer' => ['42', "Invalid request body: requires a JSON object, got 'integer'"],
            'Boolean' => ['true', "Invalid request body: requires a JSON object, got 'boolean'"],
            'Null' => ['null', "Invalid request body: requires a JSON object, got 'NULL'"],
            'List' => ['[1, 2]', "Invalid request body: requires a JSON object, got 'array'"],
            'List after whitespace' => [
                " \n\t[{\"name\": \"Walter\"}]",
                "Invalid request body: requires a JSON object, got 'array'",
            ],
        ];
    }

    public function testValidationErrorsAreAvailableAsPreviousException(): void
    {
        $exception = $this->getResolveException(Person::class, '{"name": 0, "age": "42"}');

        $this->assertSame(400, $exception->getStatusCode());
        $this->assertInstanceOf(ErrorRegistryException::class, $exception->getPrevious());
        $this->assertSame($exception->getPrevious()->getMessage(), $exception->getMessage());
        $this->assertSame(
            ['name', 'age'],
            array_map(
                static fn(ValidationException $error): string => $error->getPropertyName(),
                $exception->getPrevious()->getErrors(),
            ),
        );

        $exception = $this->getResolveException(SingleErrorPerson::class, '{"name": 0, "age": "42"}');

        $this->assertSame(400, $exception->getStatusCode());
        $this->assertInstanceOf(InvalidTypeException::class, $exception->getPrevious());
        $this->assertSame('name', $exception->getPrevious()->getPropertyName());
    }

    public function testCustomErrorRegistryWhichIsNoValidationExceptionIsConverted(): void
    {
        // A custom registry is only required to implement the interface
        $registry = new class ('Custom registry') extends Exception implements ErrorRegistryExceptionInterface {
            public function addError(ValidationException $exception): ErrorRegistryExceptionInterface
            {
                return $this;
            }

            public function getErrors(): array
            {
                return [];
            }
        };

        $model = new class implements JSONModelInterface {
            public static ?Throwable $exception = null;

            public function __construct()
            {
                if (self::$exception !== null) {
                    throw self::$exception;
                }
            }

            public function meta(): Meta
            {
                return new Meta([]);
            }
        };
        $model::$exception = $registry;

        $exception = $this->getResolveException($model::class, '{}');

        $this->assertSame(400, $exception->getStatusCode());
        $this->assertSame('Custom registry', $exception->getMessage());
        $this->assertSame($registry, $exception->getPrevious());
    }

    private function resolve(?string $type, string $body, bool $isVariadic = false): array
    {
        return (new JSONModelValueResolver())->resolve(
            Request::create('/', 'POST', content: $body),
            new ArgumentMetadata('person', $type, $isVariadic, false, null),
        );
    }

    private function getResolveException(string $type, string $body): BadRequestHttpException
    {
        try {
            $this->resolve($type, $body);
        } catch (BadRequestHttpException $exception) {
            return $exception;
        }

        $this->fail('The body must be rejected');
    }
}
