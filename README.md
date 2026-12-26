[![Latest Version](https://img.shields.io/packagist/v/wol-soft/php-json-schema-model-generator-symfony-converter.svg)](https://packagist.org/packages/wol-soft/php-json-schema-model-generator-symfony-converter)
[![Minimum PHP Version](https://img.shields.io/badge/php-%3E%3D%208.4-8892BF.svg)](https://php.net/)
[![Maintainability](https://qlty.sh/gh/wol-soft/projects/php-json-schema-model-generator-symfony-converter/maintainability.svg)](https://qlty.sh/gh/wol-soft/projects/php-json-schema-model-generator-symfony-converter)
[![Build Status](https://github.com/wol-soft/php-json-schema-model-generator-symfony-converter/actions/workflows/main.yml/badge.svg)](https://github.com/wol-soft/php-json-schema-model-generator-symfony-converter/actions/workflows/main.yml)
[![Coverage Status](https://coveralls.io/repos/github/wol-soft/php-json-schema-model-generator-symfony-converter/badge.svg?branch=master)](https://coveralls.io/github/wol-soft/php-json-schema-model-generator-symfony-converter?branch=master)
[![MIT License](https://img.shields.io/packagist/l/wol-soft/php-json-schema-model-generator-symfony-converter.svg)](https://github.com/wol-soft/php-json-schema-model-generator-symfony-converter/blob/master/LICENSE)

# php-json-schema-model-generator-symfony-converter

Provides a symfony converter for models generated with the [wol-soft/php-json-schema-model-generator](https://github.com/wol-soft/php-json-schema-model-generator) library.

## Requirements ##

- Requires at least PHP 8.4
- Requires Symfony 6.4, 7.4 or at least 8.1

## Installation ##

The recommended way to install php-json-schema-model-generator-symfony-converter is through [Composer](http://getcomposer.org):
```
$ composer require wol-soft/php-json-schema-model-generator-symfony-converter
```

Make sure the `PHPModelGeneratorBundle` is part of your bundle configuration (`config/bundles.php`):

```php
<?php

return [
    Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
    PHPModelGenerator\Bundle\PHPModelGeneratorBundle::class => ['all' => true],
];
```

## Usage ##

Use the generated models as arguments of your controller actions. The models are instantiated automatically from the JSON body of the request:

```php
#[Route('/person', methods: ['POST'])]
public function create(Person $person): Response
{
    return new Response("{$person->getName()}: {$person->getAge()}");
}
```

An empty body and an empty list (`[]`) are treated like an empty object. Nullable arguments and arguments with a default value are instantiated from the body as well. Union types and variadic arguments are not supported.

### Invalid requests ###

If the model can't be created from the body, a `Symfony\Component\HttpKernel\Exception\BadRequestHttpException` is thrown and the application responds with the status code 400:

| Reason | `getPrevious()` of the exception |
|---|---|
| The body is malformed JSON | `JsonException` |
| The body is valid JSON, but not an object | `null` |
| The validation of the model fails | The exception thrown by the model: an `ErrorRegistryExceptionInterface` if the model collects errors, otherwise a `ValidationException` |

Only models created from the request result in the status code 400. If your application creates an invalid model itself the exception of the model is thrown unchanged.

By default, Symfony doesn't add the validation errors to the response. Register an exception listener to provide them:

```php
#[AsEventListener]
class ValidationExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (
            !$exception instanceof BadRequestHttpException ||
            !$exception->getPrevious() instanceof JSONModelValidationException
        ) {
            return;
        }

        $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], $exception->getStatusCode()));
    }
}
```

### Access checks ###

The model is created before the access checks of the controller are executed. Consequently, it can be used as the subject of a check:

```php
#[Route('/person', methods: ['POST'])]
#[IsGranted('PERSON_CREATE', subject: 'person')]
public function create(Person $person): Response
```

A request with an invalid body is therefore answered with the status code 400 even if the access would have been denied. To reject such requests without validating the body, restrict the route with `access_control` in the security configuration, which is checked before the model is created.

For a running example you can have a look into the demo application located in the tests of this library. It includes a JSON Schema (`tests/App/Schema/person.json`), the generation step (`tests/bootstrap.php`), an exception listener (`tests/App/Event/ExceptionListener.php`) and a controller utilizing the generated model (`tests/App/Controller/PersonController.php`).

## Upgrading from 2.x ##

- PHP 8.4 and Symfony 6.4, 7.4 or at least 8.1 are required.
- `sensio/framework-extra-bundle` is no longer used. If your application doesn't use it otherwise, remove the `SensioFrameworkExtraBundle` from `config/bundles.php` and delete the `sensio_framework_extra` configuration.
- The `JSONModelConverter` (service `json_model_converter`) is replaced by the `JSONModelValueResolver`. Replace `@ParamConverter` annotations by the type of the controller argument.
- A failed validation throws a `BadRequestHttpException`. Exception listeners which check for a `JSONModelValidationException` must check `$event->getThrowable()->getPrevious()` instead.
- Bodies which are not a JSON object are rejected. Before, malformed JSON was treated like an empty body.
- A request attribute with the name of the argument takes precedence over the body. Rename the argument if the route contains a placeholder with the same name.

## Tests ##

The library is tested via [PHPUnit](https://phpunit.de/).

After installing the dependencies of the library via `composer update` you can execute the tests with `./vendor/bin/phpunit` (Linux) or `vendor\bin\phpunit.bat` (Windows). The test names are optimized for the usage of the `--testdox` output.
