<?php

declare(strict_types=1);

namespace PHPModelGenerator\Bundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class PHPModelGeneratorBundleTest extends WebTestCase
{
    private const string ENVIRONMENT_WITHOUT_EXCEPTION_LISTENER = 'without_exception_listener';

    public function testValidRequest(): void
    {
        $response = $this->post('/person/', '{"name": "Walter", "age": 42}');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Walter: 42', $response->getContent());
    }

    #[DataProvider('invalidModelDataProvider')]
    public function testInvalidModelDataReturns400(string $path, string $body, string $expectedMessage): void
    {
        // The exception listener of the application is able to process the validation errors
        $response = $this->post($path, $body);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame($expectedMessage, json_decode($response->getContent(), true)['error']);

        // Without an exception listener the status code is kept and no details are exposed
        self::ensureKernelShutdown();
        $response = $this->post($path, $body, self::ENVIRONMENT_WITHOUT_EXCEPTION_LISTENER);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertStringNotContainsString($expectedMessage, $response->getContent());
    }

    public static function invalidModelDataProvider(): array
    {
        $missingName = <<<'MSG'
            Missing required value for 'name'
            Invalid type for 'name': requires 'string', got 'NULL'
            MSG;

        return [
            'Empty body' => ['/person/', '', $missingName],
            'Empty object' => ['/person/', '{}', $missingName],
            'Empty list' => ['/person/', '[]', $missingName],
            'Only age' => ['/person/', '{"age": 42}', $missingName],
            'Object with consecutive numeric keys' => ['/person/', '{"0": "Walter", "1": 42}', $missingName],
            'Invalid name' => [
                '/person/',
                '{"name": 0}',
                "Invalid type for 'name': requires 'string', got 'integer'",
            ],
            'Multiple errors' => [
                '/person/',
                '{"name": 0, "age": "42"}',
                <<<'MSG'
                Invalid type for 'name': requires 'string', got 'integer'
                Invalid type for 'age': requires 'int', got 'string'
                MSG,
            ],
            'Model without error collection' => [
                '/person/single-error',
                '{"name": 0, "age": "42"}',
                "Invalid type for 'name': requires 'string', got 'integer'",
            ],
        ];
    }

    public function testBodyWhichIsNoJsonObjectReturns400(): void
    {
        $this->assertSame(400, $this->post('/person/', '{broken')->getStatusCode());
    }

    public function testModelIsAvailableAsSubjectOfAccessChecks(): void
    {
        // The model must be created before the access checks, a deferred creation would hide it from the voter
        $response = $this->post('/person/is-granted', '{"name": "Walter", "age": 42}');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Walter: 42', $response->getContent());

        self::ensureKernelShutdown();
        $response = $this->post('/person/is-granted', '{"name": "Jesse", "age": 42}');

        $this->assertSame(401, $response->getStatusCode());

        // Without a valid model there is no subject to check
        self::ensureKernelShutdown();
        $response = $this->post('/person/is-granted', '{"name": 0}');

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testAccessControlIsCheckedBeforeTheBodyIsValidated(): void
    {
        $this->assertSame(401, $this->post('/person/access-control', '{"name": 0}')->getStatusCode());
    }

    public function testModelPassedToForwardedRequestIsNotReplacedByTheBody(): void
    {
        $response = $this->post('/person/forward', '{"name": "Walter", "age": 42}');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Forwarded: 1', $response->getContent());
    }

    public function testInvalidModelWhichIsNotCreatedFromTheRequestReturns500(): void
    {
        $this->assertSame(500, $this->post('/person/server-error', '{"name": "Walter"}')->getStatusCode());
    }

    private function post(string $path, string $body, string $environment = 'test'): Response
    {
        $client = self::createClient(['environment' => $environment, 'debug' => false]);
        $client->request('POST', $path, content: $body);

        return $client->getResponse();
    }
}
